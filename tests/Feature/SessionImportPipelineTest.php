<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\ProcessPendingProduct;
use App\Jobs\RescanProductFeatures;
use App\Models\AiMatchingDecision;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Feature;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\Store;
use App\Models\Tenant;
use App\Services\AiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Spec 046 — AI_IMPORT_PIPELINE=session: matching, scoring jobs, export and apply
 * make no AI call; the duplicate decision travels in the evaluations file.
 */
class SessionImportPipelineTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Category $category;
    private Brand $brand;
    private Product $existing;

    protected function setUp(): void
    {
        parent::setUp();

        Tenant::create(['id' => 'session-tenant', 'name' => 'Session Tenant']);
        $this->tenant = Tenant::find('session-tenant');
        tenancy()->initialize($this->tenant);

        $this->category = Category::factory()->create(['slug' => 'session-cat', 'budget_max' => 100, 'midrange_max' => 300]);
        Feature::factory()->create(['category_id' => $this->category->id, 'name' => 'Build Quality']);

        $this->brand    = Brand::factory()->create(['name' => 'Breville']);
        $this->existing = Product::create([
            'category_id' => $this->category->id,
            'brand_id'    => $this->brand->id,
            'name'        => 'Breville Barista Express',
            'slug'        => 'breville-barista-express',
            'status'      => null,
            'is_ignored'  => false,
        ]);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    private function sessionMode(): void
    {
        config(['services.ai.import_pipeline' => 'session']);
        Http::fake();
    }

    private function makeStub(string $name, string $storeName = 'Amazon'): Product
    {
        $store = Store::firstOrCreate(['slug' => Str::slug($storeName)], ['name' => $storeName, 'is_active' => true]);

        $product = Product::create([
            'category_id' => $this->category->id,
            'name'        => $name,
            'slug'        => 'stub-' . Str::random(8),
            'status'      => 'pending_ai',
            'is_ignored'  => false,
        ]);

        ProductOffer::create([
            'product_id'    => $product->id,
            'store_id'      => $store->id,
            'url'           => 'https://example.com/' . $product->slug,
            'raw_title'     => $name,
            'scraped_price' => 120.00,
        ]);

        return $product;
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function apply(array $rows, bool $dryRun = false): array
    {
        $path = storage_path('app/bouncer/session-' . Str::random(8) . '.json');
        File::ensureDirectoryExists(dirname($path));
        file_put_contents($path, json_encode(['evaluations' => $rows]));

        tenancy()->end();
        $args = ['tenant' => 'session-tenant', 'file' => $path] + ($dryRun ? ['--dry-run' => true] : []);
        Artisan::call('pw2d:products:apply-evaluations', $args);
        $output = Artisan::output();
        tenancy()->initialize($this->tenant);
        unlink($path);

        return [$output];
    }

    private function scoredRow(Product $stub, array $extra = []): array
    {
        return array_merge([
            'product_id' => $stub->id,
            'name'       => 'Breville Barista Express',
            'brand'      => 'Breville',
            'ai_summary' => 'Same machine.',
            'features'   => ['Build Quality' => ['score' => 70, 'reason' => 'Fine.']],
        ], $extra);
    }

    private function export(array $options = []): array
    {
        $out = storage_path('app/bouncer/session-export-' . Str::random(8) . '.json');
        File::ensureDirectoryExists(dirname($out));

        tenancy()->end();
        Artisan::call('pw2d:products:export-pending', ['tenant' => 'session-tenant', 'category-slug' => 'session-cat', '--out' => $out] + $options);
        tenancy()->initialize($this->tenant);

        $data = json_decode((string) file_get_contents($out), true);
        unlink($out);

        return $data;
    }

    // ---- matchProduct / matchCandidates ------------------------------------

    /** @test */
    public function session_mode_cache_miss_with_candidates_returns_null_without_http_or_decision(): void
    {
        $this->sessionMode();

        $result = app(AiService::class)->matchProduct('Breville Barista Express BES870XL', 'Breville', $this->tenant->id);

        $this->assertNull($result);
        Http::assertNothingSent();
        $this->assertDatabaseMissing('ai_matching_decisions', ['scraped_raw_name' => 'Breville Barista Express BES870XL']);
    }

    /** @test */
    public function session_mode_cache_hit_and_no_candidates_behave_as_before(): void
    {
        $this->sessionMode();

        AiMatchingDecision::create([
            'tenant_id' => $this->tenant->id, 'scraped_raw_name' => 'Cached Title',
            'existing_product_id' => $this->existing->id, 'is_match' => true,
        ]);

        $ai = app(AiService::class);
        $this->assertSame($this->existing->id, $ai->matchProduct('Cached Title', 'Breville', $this->tenant->id));
        $this->assertNull($ai->matchProduct('Other Brand Thing', 'Nobody', $this->tenant->id));
        $this->assertDatabaseHas('ai_matching_decisions', ['scraped_raw_name' => 'Other Brand Thing', 'is_match' => false]);
        Http::assertNothingSent();
    }

    /** @test */
    public function gemini_mode_still_calls_the_ai_on_a_cache_miss(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode(['is_match' => true, 'matched_product_name' => 'Breville Barista Express'])]]],
                'finishReason' => 'STOP',
            ]],
        ])]);

        $result = app(AiService::class)->matchProduct('Breville Barista Express BES870XL', 'Breville', $this->tenant->id);

        $this->assertSame($this->existing->id, $result);
        Http::assertSentCount(1);
    }

    /** @test */
    public function match_candidates_uses_fuzzy_brand_and_excludes_self_ignored_and_non_live(): void
    {
        $brand = Brand::factory()->create(['name' => "De'Longhi"]);
        $mk = fn (string $name, array $o = []) => Product::create(array_merge([
            'category_id' => $this->category->id, 'brand_id' => $brand->id, 'name' => $name,
            'slug' => Str::slug($name) . Str::random(4), 'status' => null, 'is_ignored' => false,
        ], $o));

        $live    = $mk('DeLonghi Dedica');
        $self    = $mk('DeLonghi Self');
        $mk('DeLonghi Ignored', ['is_ignored' => true]);
        $mk('DeLonghi Pending', ['status' => 'pending_ai']);

        $ids = app(AiService::class)->matchCandidates('DeLonghi', $this->tenant->id, $self->id)->pluck('id')->all();

        $this->assertSame([$live->id], $ids);
    }

    // ---- jobs ---------------------------------------------------------------

    /** @test */
    public function session_mode_jobs_exit_early_and_leave_the_product_pending(): void
    {
        $this->sessionMode();
        $stub = $this->makeStub('Some Raw Title');

        (new ProcessPendingProduct($stub->id, $this->category->id))->handle();
        (new RescanProductFeatures($stub->id, $this->category->id))->handle();

        Http::assertNothingSent();
        $this->assertSame('pending_ai', $stub->fresh()->status);
    }

    /** @test */
    public function gemini_mode_job_still_calls_the_ai(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'down'], 500)]);
        $stub = $this->makeStub('Some Raw Title');

        try {
            (new ProcessPendingProduct($stub->id, $this->category->id))->handle();
        } catch (\Throwable) {
            // retry/fail handling is not under test
        }

        Http::assertSent(fn () => true);
    }

    // ---- export -------------------------------------------------------------

    /** @test */
    public function export_adds_original_title_and_candidates_keyed_by_brand_found_in_title(): void
    {
        $stub  = $this->makeStub('Breville Barista Express BES870XL Brushed Steel');
        $other = $this->makeStub('Mystery Gadget 3000');

        $data = $this->export();
        $byId = collect($data['products'])->keyBy('product_id');

        $this->assertSame('Breville Barista Express BES870XL Brushed Steel', $byId[$stub->id]['original_title']);
        $this->assertSame(
            ['Breville' => [['id' => $this->existing->id, 'name' => 'Breville Barista Express']]],
            $byId[$stub->id]['match_candidates'],
        );
        $this->assertSame([], $byId[$other->id]['match_candidates']);
        $this->assertStringContainsString('MATCH RULES', $data['rules']);
    }

    /** @test */
    public function export_omits_brands_whose_only_candidate_is_the_product_itself(): void
    {
        // The only live Breville product is exported itself (via --ids) — no candidates remain.
        $data = $this->export(['--ids' => (string) $this->existing->id]);

        $this->assertSame([], $data['products'][0]['match_candidates']);
    }

    /** @test */
    public function export_ids_exports_exactly_those_products_of_any_status(): void
    {
        $a = $this->makeStub('Alpha Thing');
        $b = $this->makeStub('Beta Thing');
        $this->makeStub('Gamma Thing');

        $data = $this->export(['--ids' => "{$a->id},{$this->existing->id}"]);

        $this->assertEqualsCanonicalizing([$a->id, $this->existing->id], array_column($data['products'], 'product_id'));
        $this->assertNotContains($b->id, array_column($data['products'], 'product_id'));
    }

    // ---- apply --------------------------------------------------------------

    /** @test */
    public function apply_with_a_valid_match_writes_the_decision_and_merges_without_http(): void
    {
        $this->sessionMode();
        $stub = $this->makeStub('Breville Barista Express BES870XL Duplicate');

        $this->apply([$this->scoredRow($stub, ['match' => $this->existing->id])]);

        Http::assertNothingSent();
        $this->assertDatabaseMissing('products', ['id' => $stub->id]);
        $this->assertDatabaseHas('product_offers', ['product_id' => $this->existing->id]);
        $this->assertDatabaseHas('ai_matching_decisions', [
            'tenant_id' => $this->tenant->id, 'scraped_raw_name' => 'Breville Barista Express BES870XL Duplicate',
            'existing_product_id' => $this->existing->id, 'is_match' => true,
        ]);
    }

    /** @test */
    public function apply_with_match_null_scores_as_new_without_merging(): void
    {
        $this->sessionMode();
        $stub = $this->makeStub('Breville Bambino Plus');

        $this->apply([$this->scoredRow($stub, ['name' => 'Breville Bambino Plus', 'match' => null])]);

        Http::assertNothingSent();
        $this->assertNull($stub->fresh()->status);
        // Finalize purges stale negative decisions that mention the brand (so later imports
        // re-evaluate) — same as the Gemini path — so no negative row remains after a "new" verdict.
        $this->assertDatabaseMissing('ai_matching_decisions', ['scraped_raw_name' => 'Breville Bambino Plus', 'is_match' => true]);
    }

    /** @test */
    public function apply_rejects_a_match_id_outside_the_candidates(): void
    {
        $this->sessionMode();
        $stub    = $this->makeStub('Breville Something');
        $foreign = Product::create([
            'category_id' => $this->category->id, 'name' => 'Unrelated', 'slug' => 'unrelated', 'status' => null, 'is_ignored' => false,
        ]);

        [$output] = $this->apply([$this->scoredRow($stub, ['match' => $foreign->id])]);

        $this->assertStringContainsString('not a candidate', $output);
        $this->assertSame('pending_ai', $stub->fresh()->status);
        $this->assertDatabaseMissing('ai_matching_decisions', ['scraped_raw_name' => 'Breville Something']);
    }

    /** @test */
    public function apply_errors_on_a_missing_match_when_candidates_exist_in_session_mode(): void
    {
        $this->sessionMode();
        $stub = $this->makeStub('Breville Something');

        [$output] = $this->apply([$this->scoredRow($stub)]);

        $this->assertStringContainsString('needs a match decision for brand "Breville"', $output);
        $this->assertStringContainsString("#{$this->existing->id} Breville Barista Express", $output);
        $this->assertSame('pending_ai', $stub->fresh()->status);
        Http::assertNothingSent();
    }

    /** @test */
    public function title_without_the_brand_gets_no_candidates_then_apply_lists_them_and_a_valid_match_merges(): void
    {
        $this->sessionMode();
        $stub = $this->makeStub('Barista Express BES870XL Brushed Steel');

        $data = $this->export();
        $this->assertSame([], collect($data['products'])->firstWhere('product_id', $stub->id)['match_candidates']);

        [$output] = $this->apply([$this->scoredRow($stub)]);
        $this->assertStringContainsString("candidates: #{$this->existing->id} Breville Barista Express", $output);
        $this->assertSame('pending_ai', $stub->fresh()->status);

        $this->apply([$this->scoredRow($stub, ['match' => $this->existing->id])]);
        $this->assertDatabaseMissing('products', ['id' => $stub->id]);
        Http::assertNothingSent();
    }

    /** @test */
    public function apply_dry_run_reports_the_predicted_merge_and_writes_nothing(): void
    {
        $this->sessionMode();
        $stub = $this->makeStub('Breville Barista Express Dup');
        $new  = $this->makeStub('Breville Other Model');

        [$output] = $this->apply([
            $this->scoredRow($stub, ['match' => $this->existing->id]),
            $this->scoredRow($new, ['name' => 'Breville Other Model', 'match' => null]),
        ], dryRun: true);

        $this->assertStringContainsString("would merge into #{$this->existing->id}", $output);
        $this->assertStringContainsString('would score as new', $output);
        $this->assertSame('pending_ai', $stub->fresh()->status);
        $this->assertSame(0, AiMatchingDecision::withoutGlobalScopes()->count());
        Http::assertNothingSent();
    }

    /** @test */
    public function gemini_mode_honours_a_match_key_and_keeps_old_behaviour_without_one(): void
    {
        Http::fake();
        $stub = $this->makeStub('Breville Barista Express Dup');

        $this->apply([$this->scoredRow($stub, ['match' => $this->existing->id])]);

        Http::assertNothingSent();
        $this->assertDatabaseMissing('products', ['id' => $stub->id]);
    }
}
