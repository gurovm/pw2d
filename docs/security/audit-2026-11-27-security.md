# Security Audit: Spec 031 T4 — wider weekly rescan list (`GET /api/extension/rescan-list?scope=picks`)
**Date:** 2026-11-27
**Scope (uncommitted):** `app/Actions/BuildWeeklyRescanList.php` (new), `app/Http/Controllers/Api/OfferIngestionController.php`, `tests/Feature/RescanListControllerTest.php`. Context read: `routes/api.php`, `app/Http/Middleware/{VerifyExtensionToken,InitializeTenancyFromPayload,InitializeTenancyIfApplicable}.php`, `bootstrap/app.php`, the models involved, migrations for `tenant_id`/`slug`, Spec 031 §T4, `docs/project_context.md` §2 and §6, `chrome_extension/{popup,background}.js` (slug rendering only).
**Method note:** this session had no shell, so `git diff` could not be run. Both changed PHP files were read whole. The removed controller code (`picksScopeOffers()`/`pickProductSlugs()`) is described in Spec 031 "T1 build notes" and `docs/security/audit-2026-08-16-security.md` §Priority 2. Every framework/package claim below was checked in `vendor/` (Laravel 12, stancl/tenancy 3.10, PHPUnit 11.5.55). File:line references are to the current working tree.

---

## Critical (fix immediately)

None. No cross-tenant read, no auth bypass, no SQL injection. A null or spoofed tenant does not widen the result set (see Passed Checks).

## High (fix before release)

None.

## Medium (fix soon)

| # | Issue | Location | Fix |
|---|-------|----------|-----|
| **M1** | **Anyone can make `scope=picks` return HTTP 500 for 28 days by visiting a product URL with capital letters.** `clickedProductIds()` keys `$clicksBySlug` on the slug exactly as it appears in `seo_metrics.url` (line 148–151). The `Product` lookup (line 160–165) runs `slug IN (...)` on MySQL, and the default collation is `utf8mb4_unicode_ci` (`config/database.php:56`), so `Some-Slug` matches the stored `some-slug`. `pluck('id','slug')` then returns the **stored** casing, and the sort comparator reads `$clicksBySlug['some-slug']` (line 170), a key that does not exist. That raises an E_WARNING, which Laravel turns into an `ErrorException` (`vendor/.../Foundation/Bootstrap/HandleExceptions.php:47,75-76`). The comparator runs whenever 2 or more clicked products exist (`Collection::sortByMany` → `uasort`, `vendor/.../Collections/Collection.php:1627`); prod has about 60.<br>**Exploit, no credentials needed:** open `https://coffee2decide.com/product/Arkel-Tide-Espresso-Machine-546tm`. It renders 200: implicit binding is `where('slug', $value)` (`vendor/.../Eloquent/Model.php:2295`), ci collation matches, and `ProductCompare::mount()` has no canonical redirect. Click a store button. GA4 Enhanced Measurement records a `click` event with the case-preserved `pagePath`, and `GoogleAnalyticsService::fetchOutboundClicks()` stores it without changing case. From the next nightly pull, every weekly picks request for that tenant returns 500 until the row ages out of the 28-day window. The same happens if Google ever reports a mixed-case URL in GSC, or if a GA4 hit is forged with the public measurement ID. The test suite runs on sqlite (`phpunit.xml:29`), where `IN` is case-sensitive, so no test can catch it today.<br>Minor, same lines: `LIKE '%/product/%'` (line 140) also matches `/product/` inside a query string or deeper path, and `basename()` then takes the last path segment of a page that is not a product page. | `app/Actions/BuildWeeklyRescanList.php:140,148-151,160-175` | Normalise the slug once, extract it only from a real `/product/{slug}` path, re-key the DB result the same way, and never index without a default:<br>```php
->each(function (SeoMetric $row) use (&$clicksBySlug): void {
    $slug = self::productSlugFromUrl((string) $row->url);

    if ($slug !== null) {
        $clicksBySlug[$slug] = ($clicksBySlug[$slug] ?? 0) + (int) $row->clicks;
    }
});

// ...

$liveIdsBySlug = Product::query()
    ->where('tenant_id', $tenantId)
    ->where('is_ignored', false)
    ->whereNotNull('category_id')
    ->whereIn('slug', array_map('strval', array_keys($clicksBySlug)))
    ->pluck('id', 'slug')
    // MySQL's _ci collation matches "Foo" to "foo": re-key on the same normalisation as $clicksBySlug.
    ->mapWithKeys(fn ($id, $slug) => [strtolower((string) $slug) => (int) $id]);

return $liveIdsBySlug
    ->keys()
    ->sortBy([
        fn ($a, $b) => ($clicksBySlug[$b] ?? 0) <=> ($clicksBySlug[$a] ?? 0),
        fn ($a, $b) => (string) $a <=> (string) $b,
    ])
    ->take(self::CLICKED_PRODUCT_CAP)
    ->map(fn ($slug) => $liveIdsBySlug[$slug])
    ->values();

/** Lower-cased slug of a `/product/{slug}` URL or bare path; null for any other page. */
private static function productSlugFromUrl(string $url): ?string
{
    $path = parse_url($url, PHP_URL_PATH);

    return is_string($path) && preg_match('#^/product/([^/]+)/?$#i', $path, $m) === 1
        ? strtolower($m[1])
        : null;
}
```<br>Regression test. It fails on sqlite before the fix (the mixed-case row matches nothing) and passes after:<br>```php
#[Test]
public function scope_picks_matches_a_mixed_case_product_path(): void
{
    $category = $this->tenantCategory();
    $offer    = $this->makeClickableOffer($category, 'B0MIXEDCASE1', 'mixed-case-product');
    $this->makeClickableOffer($category, 'B0OTHERCLK01', 'other-clicked-product');
    $this->ga4Click($category->tenant_id, 'Mixed-Case-Product', 1);    // as GA4 records a hand-typed URL
    $this->gscClick($category->tenant_id, 'other-clicked-product', 1); // >= 2 products so the comparator runs

    $this->assertContains($offer->id, array_column($this->pickRows(), 'offer_id'));
}
``` |

## Low (fix when convenient)

| # | Issue | Location | Fix |
|---|-------|----------|-----|
| **L1** | **One offer URL with no path makes the whole weekly list return 500.** The action declares `strict_types=1`. Under strict typing, passing `null` or `false` to an internal function's `string` parameter throws `TypeError`; there is no coercion. `parse_url($url, PHP_URL_PATH)` returns `null` for `https://www.amazon.com?tag=x` and `false` for badly malformed URLs. The ingest rule `'url' => 'required\|url\|max:2000'` accepts path-less URLs, because the path group in `Str::isUrl` is optional (`vendor/.../Support/Str.php:632`). A token holder, or a Filament edit, can store such a URL. Any pick, comparison-page or clicked product that owns it then breaks the `scope=picks` response. T4 widens the product set from about 80 to about 150 offers and up to 150 products, so one bad row now has a bigger blast radius. Line 148 already guards with `(string)`; line 61 does not. The same pattern exists before this change at controller line 129 (`scope=category`). | `app/Actions/BuildWeeklyRescanList.php:61`; `app/Http/Controllers/Api/OfferIngestionController.php:129` (existing) | ```php
'asin' => basename((string) parse_url($offer->url, PHP_URL_PATH)),
```<br>Apply in both places. Also apply the still-open 08-16 recommendation to require `https` on ingestion: `'url' => ['required', 'max:2000', 'url:https']`. Test:<br>```php
#[Test]
public function scope_picks_survives_an_offer_url_without_a_path(): void
{
    $category = Category::factory()->create();
    $offer    = $this->makeOffer($category, 'B0NOPATH001');
    $offer->forceFill(['url' => 'https://www.amazon.com?tag=x'])->saveQuietly();
    $this->makeLandingPageWithPicks($category, 'best-no-path', [$offer->product_id]);

    $this->getJson('/api/extension/rescan-list?scope=picks')
        ->assertOk()
        ->assertJsonPath('offers.0.asin', '');
}
``` |
| **L2** | **The spec promises picks are never pushed past the 500-row cap; the code does not enforce that, and part of the clicked ranking can be forged without logging in.** (a) `CLICKED_PRODUCT_CAP` limits **products**, not offers. The 500-row `limit` (line 53) is applied after `ORDER BY COALESCE(health_checked_at, updated_at)` (line 52), so rows are cut by staleness, not by priority. If 150 clicked products × their offers + picks + comparison products go over 500, the freshest rows are dropped silently. Picks are checked every week, so they are often the freshest, and they would be dropped first. The response gives no sign that rows were cut. (b) `ga4_outbound_clicks` comes from client-side GA4 `click` events. Anyone can send these with the property's public measurement ID, so an outsider can choose which live products fill the 150 clicked slots and push really-clicked products out. Today the run is about 150 rows, so this is latent. It becomes real if the tenant's multi-store catalog grows or someone spams GA4. | `app/Actions/BuildWeeklyRescanList.php:31,40-42,48-54,142-144` | Cut by priority group first, then hand the walk back in oldest-first order (the query is already bounded by picks + comparison products + 150):<br>```php
$pickSlugs = $this->pickProductSlugs($tenantId);
$vsSlugs   = $this->vsPageProductSlugs($tenantId);
$slugsByProductId = $pickSlugs + $vsSlugs
    + $this->clickedProductIds($tenantId)->mapWithKeys(fn (int $id) => [$id => null])->all();

// 0 = pick, 1 = comparison page, 2 = clicked — the cap drops clicked rows first, never picks.
$tier = fn (int $productId): int => match (true) {
    isset($pickSlugs[$productId]) => 0,
    isset($vsSlugs[$productId])   => 1,
    default                       => 2,
};
$staleness = fn (ProductOffer $o): int => ($o->health_checked_at ?? $o->updated_at)?->getTimestamp() ?? 0;

return ProductOffer::query()
    ->where('tenant_id', $tenantId)
    ->whereIn('product_id', array_keys($slugsByProductId))
    ->with('product:id,category_id')
    ->get(['id', 'product_id', 'url', 'health_checked_at', 'updated_at'])
    ->sortBy([
        fn ($a, $b) => $tier($a->product_id) <=> $tier($b->product_id),
        fn ($a, $b) => $staleness($a) <=> $staleness($b),
    ])
    ->take(500)
    ->sortBy($staleness)   // contract: the walk itself stays oldest-first
    ->values()
    ->map(/* unchanged row shape */);
```<br>For (b), the owner decides: rank by GSC clicks first and use GA4 only as a tie-breaker, or require at least 2 GA4 clicks for products with no GSC click. |
| **L3** | **`handle()` accepts `null`, which the spec does not allow.** Spec 031 §T4 specifies `handle(string $tenantId)`. The code takes `?string` (line 37). With `null`, Eloquent's 2-argument `where('tenant_id', null)` compiles to `tenant_id IS NULL` (`vendor/.../Eloquent/Builder.php:361` passes `func_get_args()`; `vendor/.../Query/Builder.php:898-899,936-937`). `TenantScope` is inactive when tenancy is not initialized (`vendor/stancl/tenancy/src/Database/TenantScope.php:16`). A null call would therefore return the orphan rows with a NULL `tenant_id`, which are legal on `products`, `product_offers`, `landing_pages` and `vs_pages` (all `->nullable()` in their migrations). It would **not** return other tenants' rows. On this route `null` cannot happen, because `InitializeTenancyFromPayload` either initializes a real tenant or returns 422/404. A future console or job caller passing `tenant('id')` from central context would quietly get the wrong (orphan) set instead of an error. | `app/Actions/BuildWeeklyRescanList.php:37`; `app/Http/Controllers/Api/OfferIngestionController.php:106` | Fail closed at both ends:<br>```php
public function handle(string $tenantId): Collection
```<br>```php
$tenantId = tenant('id');
abort_if(! is_string($tenantId) || $tenantId === '', 403, 'Tenant context required.');
// ...
? $weeklyList->handle($tenantId)
```<br>The older `scope_picks_*` tests currently depend on the null path (they run with `InitializeTenancyFromPayload` disabled and `CategoryFactory` writes no `tenant_id`). Move them into a tenant the way `tenantCategory()` already does. |
| **L4** | **The new isolation tests pass even with the filters they are meant to protect removed.** In `scope_picks_does_not_include_another_tenants_clicked_product` (test lines 562–592), tenant B's clicked slug (`tenant-b-product`) differs from every tenant A slug. Deleting `->where('tenant_id', $tenantId)` from the `SeoMetric` query (action line 138) still passes, because the tenant-scoped `Product` lookup drops B's slug. `products` is unique on `(tenant_id, slug)` (`2026_03_21_120000_add_tenant_id_to_core_tables.php:48`), so two tenants can share a slug, and that is the case the filter exists for. Also missing: a picks entry or comparison page in tenant A that points at a tenant B `product_id` (the final `ProductOffer` filter is the only barrier for that), a mixed-case path test (M1), and a path-less URL test (L1). | `tests/Feature/RescanListControllerTest.php:562-592` | Add:<br>```php
#[Test]
public function scope_picks_ignores_another_tenants_clicks_on_a_shared_product_slug(): void
{
    Tenant::create(['id' => 'slug-tenant-a', 'name' => 'A']);
    Tenant::create(['id' => 'slug-tenant-b', 'name' => 'B']);

    tenancy()->initialize(Tenant::find('slug-tenant-a'));
    $this->makeClickableOffer(Category::factory()->create(), 'B0SHAREDA001', 'shared-slug');
    tenancy()->end();

    tenancy()->initialize(Tenant::find('slug-tenant-b'));
    $this->makeClickableOffer(Category::factory()->create(), 'B0SHAREDB001', 'shared-slug');
    $this->gscClick('slug-tenant-b', 'shared-slug', 40); // only B's page was clicked
    tenancy()->end();

    $this->withMiddleware([InitializeTenancyFromPayload::class]);

    $this->withHeaders(['X-Tenant-Id' => 'slug-tenant-a'])
        ->getJson('/api/extension/rescan-list?scope=picks')
        ->assertOk()
        ->assertJsonCount(0, 'offers');
}

#[Test]
public function scope_picks_never_returns_a_foreign_product_referenced_by_a_pick_or_vs_page(): void
{
    Tenant::create(['id' => 'ref-tenant-a', 'name' => 'A']);
    Tenant::create(['id' => 'ref-tenant-b', 'name' => 'B']);

    tenancy()->initialize(Tenant::find('ref-tenant-b'));
    $foreign = $this->makeOffer(Category::factory()->create(), 'B0FOREIGN001');
    tenancy()->end();

    tenancy()->initialize(Tenant::find('ref-tenant-a'));
    $categoryA = Category::factory()->create();
    $own       = $this->makeOffer($categoryA, 'B0OWNOFFER01');
    $this->makeLandingPageWithPicks($categoryA, 'a-best', [$foreign->product_id]);
    VsPage::factory()->create([
        'tenant_id' => 'ref-tenant-a', 'category_id' => $categoryA->id, 'slug' => 'own-vs-foreign',
        'product_a_id' => $own->product_id, 'product_b_id' => $foreign->product_id,
    ]);
    tenancy()->end();

    $this->withMiddleware([InitializeTenancyFromPayload::class]);

    $ids = collect($this->withHeaders(['X-Tenant-Id' => 'ref-tenant-a'])
        ->getJson('/api/extension/rescan-list?scope=picks')->assertOk()->json('offers'))
        ->pluck('offer_id')->all();

    $this->assertSame([$own->id], $ids);
}
```<br>Add the M1 and L1 tests given above as well. |

## Low / Informational

- **Shared extension token (08-16 audit H3) is still open and unchanged by this diff.** Anyone with the token can pick any tenant with `X-Tenant-Id` and read that tenant's weekly list. This is by design today. T4 adds no new authority.
- **New data in the response, visible only to token holders:** `landing_page_slug` now includes `vs/{slug}` for **draft** comparison pages (draft guide slugs were already exposed since T1). The clicked set reveals which products had at least 1 click in 28 days. No click counts, SEO metrics, tenant ids or other tenants' data appear. The extension renders slugs with `textContent` (`popup.js:540,549`), so no DOM injection.
- **Existing issue, not from this diff — `?tenant_id[]=x` with no header returns 500.** `Tenant::find(array)` returns a Collection (`vendor/.../Eloquent/Builder.php:564-565`). The middleware's `! $tenant` check does not catch it. `tenancy()->initialize()` accepts any object, and `BootstrapTenancy` then calls the default resolver typed `Tenant $tenant` (`vendor/stancl/tenancy/src/Tenancy.php:80`), which throws `TypeError`. The request fails closed and nothing is widened. Fix in `InitializeTenancyFromPayload::handle()`: `if (! is_string($tenantId) || $tenantId === '') { return response()->json(['error' => 'Tenant ID required.'], 422); }`.
- **Existing issue, not from this diff — `scope=category` with `category_id[]=a&category_id[]=b`.** `exists` counts array members (`vendor/.../ValidatesAttributes.php:1003-1011`), then `(int)` of an array is `1` (`OfferIngestionController.php:107`), so the wrong category is returned. It is still tenant-scoped by the `BelongsToTenant` global scope on `ProductOffer` and on the `whereHas('product')` subquery. Fix: `['required', 'integer', Rule::exists(...)]`.
- **Test style.** The file mixes `/** @test */` (21 methods, including both cross-tenant tests and both 403 tests) with `#[Test]`. PHPUnit 11.5.55 falls back to annotations method by method (`vendor/phpunit/phpunit/src/Metadata/Parser/ParserChain.php:58-64`) and warns that doc-comment metadata "will no longer be supported in PHPUnit 12" (`AnnotationParser.php:436`). After upgrading to PHPUnit 12, those 21 methods would silently stop running, because none starts with `test`. Convert them to `#[Test]`.
- **Load:** each `scope=picks` request now adds a 28-day `seo_metrics` aggregate (filtered by `idx_tenant_date`, then a leading-wildcard `LIKE`) and a `whereIn` of up to roughly 14k bound slugs (GA4 pull capped at 500 rows per day). Only token holders can call it, throttled at 120/min. Acceptable.

## Passed Checks

- **Auth order:** `VerifyExtensionToken` runs first in the route group (`routes/api.php:49-56`). It fails secure when the token is not configured (403), compares with `hash_equals`, and returns 403 before any tenancy or DB work. Both 403 tests are still present.
- **Tenant resolution:** a missing header returns 422 and an unknown id returns 404 (`InitializeTenancyFromPayload.php:26-34`). The action gets `tenant('id')` from the **loaded model** (`vendor/stancl/tenancy/src/helpers.php:33`), not the raw header, so case or trailing-space variants that MySQL's ci/PAD SPACE collation resolves still produce the canonical id. `InitializeTenancyIfApplicable` is attached to `web` only (`bootstrap/app.php:15-17`) and does not run on API routes.
- **Every query in the action filters `tenant_id` explicitly:** landing pages (line 84), comparison pages (111), `seo_metrics` (138; the model has no trait, confirmed `SeoMetric.php:45-47`), products (161), offers (49). Tenancy is initialized on this route, so `TenantScope` also adds `tenant_id = ?` to `LandingPage`, `VsPage`, `Product` and `ProductOffer` (`TenantScope.php:16-20`), including the `product:id,category_id` eager load.
- **The final offer query is the backstop.** Product ids taken from `picks` JSON or `vs_pages.product_a_id/b_id` are never trusted to stay in-tenant on their own. Offers are re-filtered by `tenant_id`, so a stale or foreign id cannot surface another tenant's offer. `seo_metrics.tenant_id` is NOT NULL (`2026_04_11_130000_create_seo_metrics_table.php:15`), so a null tenant yields no clicked products.
- **Null or spoofed tenant cannot widen the set:** null becomes `IS NULL` (orphans only, unreachable on this route, see L3). A mismatch between an explicit id and the initialized tenant ANDs to an empty set on every trait-scoped model.
- **Injection:** no request value reaches SQL except the tenant id (bound) and, under `scope=category`, the validated `category_id`. `LIKE '%/product/%'` is a constant. `selectRaw` binds `'gsc'`. `orderByRaw` is a constant. Slugs from `seo_metrics` reach SQL only as bound `whereIn` parameters. No `LIKE` runs against the `picks` JSON column (Spec 030 §B1 respected).
- **Parameter confusion:** `scope[]=picks` and `scope=Picks` return 422 (`ValidatesAttributes.php:1521`). `category_id` is never read under `scope=picks`, so it cannot be used as an oracle (unchanged from T1).
- **Extension contract unchanged:** same URL, parameters and row shape, so the `popup.js`/`content.js` rule is not triggered. Null `landing_page_slug` rows are a no-op in `noteFlaggedGuide()` (`background.js:296`). The 08-16 M3 navigation allowlist still gates every walked URL.
- **Mass assignment / models:** no model changed. All models touched define `$fillable` including `tenant_id`.
