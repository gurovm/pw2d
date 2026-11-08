<?php

namespace App\Jobs;

use App\Actions\FinalizeProductEvaluation;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\AiService;
use Illuminate\Support\Facades\Log;

/**
 * Re-scores a product's feature values against the current category feature set
 * and recalculates its price tier using the category's dynamic thresholds.
 *
 * Unlike ProcessPendingProduct, this job intentionally skips:
 *  - Stage 1: Data Quality Gate (product is already approved)
 *  - Stage 2/2.5: Name & brand normalization (no identity changes)
 *  - Image download (image is already stored)
 *
 * Use this when category features are added/changed and existing products
 * need their scores refreshed.
 */
class RescanProductFeatures implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 60;
    public array $backoff = [10, 60, 300]; // 10s, 1min, 5min

    public function __construct(
        private readonly int $productId,
        private readonly int $categoryId,
    ) {}

    public function handle(): void
    {
        // Spec 046: session mode — re-scoring happens in the operator session (export --ids); no AI call here.
        if (config('services.ai.import_pipeline') === 'session') {
            return;
        }

        // Perf H2 (2026-08-16 audit): 'offers.store' — best_price (read a few
        // lines below) now reads $offer->store for the commission/priority
        // tiebreak; without this eager load, every offer on this product
        // triggered its own Store lazy-load.
        $product  = Product::with('offers.store')->find($this->productId);
        $category = Category::with('features')->find($this->categoryId);

        if (!$product || !$category || $category->features->isEmpty()) {
            Log::warning('RescanProductFeatures: product or category not found', [
                'product_id'  => $this->productId,
                'category_id' => $this->categoryId,
            ]);
            return;
        }

        try {
            // Recalculate price tier from best offer price + category thresholds
            $newPriceTier = $category->priceTierFor($product->best_price);
            if ($newPriceTier !== null && $newPriceTier !== $product->price_tier) {
                $product->update(['price_tier' => $newPriceTier]);
                $product->refresh();
            }

            $featureMap = $category->features->mapWithKeys(fn ($f) => [
                $f->name => ['unit' => $f->unit, 'is_higher_better' => $f->is_higher_better],
            ])->toArray();

            $budgetMax   = $category->budget_max ?? 50;
            $midrangeMax = $category->midrange_max ?? 150;
            $priceNote = match ($product->price_tier) {
                1       => "Budget (under \${$budgetMax})",
                2       => "Mid-range (\${$budgetMax}–\${$midrangeMax})",
                3       => "Premium (over \${$midrangeMax})",
                default => 'unknown price tier',
            };
            $ratingNote = $product->amazon_rating
                ? "{$product->amazon_rating}/5 stars ({$product->amazon_reviews_count} reviews)"
                : 'no rating data available';

            $aiService = app(AiService::class);
            $result = $aiService->rescanFeatures($product->name, $priceNote, $ratingNote, $featureMap, $product->tenant_id);
            $parsed = $result['parsed'];

            if (empty($parsed['features']) || !is_array($parsed['features'])) {
                throw new \Exception('Invalid AI response: missing features object');
            }

            // Spec 039 T2 — shared with ProcessPendingProduct (closes todo L2).
            FinalizeProductEvaluation::applyFeatureScores($product, $category, $parsed['features']);

            Log::info('RescanProductFeatures: completed', [
                'product_id' => $product->id,
                'name'       => $product->name,
            ]);

        } catch (\Exception $e) {
            Log::error('RescanProductFeatures: failed', [
                'product_id' => $this->productId,
                'error'      => $e->getMessage(),
            ]);

            throw $e; // trigger queue retry with backoff; on the final attempt this
                      // lets the queue worker record the failure in failed_jobs.
        }
    }
}
