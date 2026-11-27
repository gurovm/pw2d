# Performance Audit: Spec 031 T4, wider weekly rescan list (uncommitted)
**Date:** 2026-11-27
**Scope:** `app/Actions/BuildWeeklyRescanList.php` (new), `app/Http/Controllers/Api/OfferIngestionController.php` (`rescanList()` now delegates `scope=picks`), `tests/Feature/RescanListControllerTest.php` (test-suite cost only).
**Method:** Code reading only. This session had no shell, so I could not run `git diff` or `EXPLAIN`. The controller was audited as it stands now: `picksScopeOffers()`/`pickProductSlugs()` are gone and the `picks` branch calls the action (`OfferIngestionController.php:105-107`). `categoryScopeOffers()` (`:112-132`) matches the spec's "untouched", but I did not compare it with HEAD line by line. The local DB is empty, so all row counts below are worked out from the spec's 11-27 prod figures and from what the GSC and GA4 pullers write. None were measured.

## Summary
The endpoint makes **6 queries** (5 when no product page got a click). There is no N+1, and every query reaches its rows through an index that starts with `tenant_id`. The only query that reads many rows is `seo_metrics`. It reads the tenant's last 28 days through `idx_tenant_date` and keeps only the few rows with clicks. I estimate 10k to 30k rows read today, with a hard ceiling around 70k. That costs tens of milliseconds, twice a week. **No index or cache is worth adding at this traffic.**

1. **Low:** `seo_metrics` reads the tenant's whole 28-day slice to find the few rows with clicks. The `url LIKE '%/product/%'` filter and the click columns can't be checked from any index. No change at this scale.
2. **Low:** the clicked-product set is capped in PHP, after all clicked slugs have been loaded and looked up. It grows with traffic, not with the cap. No change until thousands of products get clicks.
3. **Low:** the aggregate `seo_metrics` result is hydrated as `SeoMetric` models. A few hundred models at most. Not worth a change on its own.
4. **Low:** the 151-product cap test does about 755 inserts. I estimate well under a second on sqlite `:memory:`. Optional trims are listed below.

Counts (performance): **Critical 0 · High 0 · Medium 0 · Low 4.**
I also found two correctness issues while tracing the queries. They are listed at the end for the code reviewer and are not counted above. One could make the endpoint return 500 for a whole 28-day window.

## Query by query

`tenant_id = ?` shows up twice on the four models with `BelongsToTenant` (`LandingPage`, `VsPage`, `Product`, `ProductOffer`). Once is the explicit `where`, once the global scope, because `InitializeTenancyFromPayload` runs on this route (`routes/api.php:49-55`). MySQL treats the duplicate as one equality, so it costs nothing. `SeoMetric` has no trait, so its explicit filter at `:138` is the only one, which is correct.

| # | Query (location) | Index used, and why | Rows read (today, est.) | Rows into PHP |
|---|---|---|---|---|
| 1 | `landing_pages` `slug, picks` `WHERE tenant_id ORDER BY slug` (`BuildWeeklyRescanList.php:83-86`) | `landing_pages_tenant_id_slug_unique (tenant_id, slug)`: equality on the first column, and rows come back already sorted by slug, so no filesort | about 6 per tenant | about 6 models, `picks` JSON decoded |
| 2 | `vs_pages` `slug, product_a_id, product_b_id` `WHERE tenant_id ORDER BY slug` (`:110-113`) | `vs_pages_tenant_id_slug_unique (tenant_id, slug)`, same reason | 0-2 | 0-2 models |
| 3 | `seo_metrics` grouped by `url` (`:137-146`) | `idx_tenant_date (tenant_id, metric_date)`: equality on `tenant_id` plus a range on `metric_date`. `idx_tenant_source_date (tenant_id, source, metric_date)` works equally well: the range optimizer turns the OR at `:141-143` into `source IN ('gsc','ga4')`, which gives two ranges covering the same rows, because the enum has only those two values. `uniq_tenant_source_urlhash_date` is not useful, since `url_hash` sits before `metric_date`. Details below. | 10k-30k (ceiling ~70k) | one row per clicked product URL, a few hundred at most |
| 4 | `products` `id, slug` `WHERE tenant_id AND is_ignored = 0 AND category_id IS NOT NULL AND slug IN (...)` (`:160-165`) | `products_tenant_id_slug_unique (tenant_id, slug)` (`2026_03_21_120000_add_tenant_id_to_core_tables.php:48`): one unique lookup per slug. `is_ignored` and `category_id` are checked on the fetched row. | ≈ number of clicked slugs (~60-100) | `pluck`, no models |
| 5 | `product_offers` `WHERE tenant_id AND product_id IN (...) ORDER BY COALESCE(health_checked_at, updated_at) LIMIT 500` (`:48-54`) | `product_offers_product_id_store_id_unique (product_id, store_id)` (leftmost `product_id`), or the plain `product_id` FK index re-added in `2026_03_28_000002`. One lookup per product, then `tenant_id` is checked on the row. The `ORDER BY` is an expression, so it is a filesort, but over ~95 rows today (~250 even with a full 150 clicked products) in the sort buffer: under a millisecond. | ~95 (c2d), ~52 (pw2d) | the same, at most 500 models |
| 6 | eager `products` `id, category_id WHERE id IN (...)` (`:51`) | `PRIMARY` | ≤ number of products in the union (~100-210) | at most ~210 models |

- **No N+1.** `$offer->product?->category_id` (`:59`) reads the relation loaded at `:51`. The eager load only works because `product_id` is in the selected columns at `:54`, and it is.
- **`array_map('strval', ...)` at `:164` keeps index #4 usable.** If a numeric-looking slug went through as a PHP int, MySQL would compare the varchar `slug` column with a number. It would then convert every row's slug to a number, and `products_tenant_id_slug_unique` could no longer be used. The cast is needed, not cosmetic.
- **IN-list sizes.** Query 5 gets up to ~210 product ids. That reaches `eq_range_index_dive_limit` (default 200), so MySQL estimates the row count from index statistics instead of index dives. For lookups on a unique or near-unique `product_id` the plan stays the same. Harmless.

### The `seo_metrics` query in detail (`:137-146`)
- **What the index narrows:** `tenant_id = ?` and `metric_date >= today-28`, through `idx_tenant_date` (or the equal two-range plan on `idx_tenant_source_date`). Both sources are read. Neither index covers the query, so every row in the slice costs a primary-key lookup.
- **What no index can narrow:**
  - `url LIKE '%/product/%'` starts with a wildcard, so no B-tree can use it. `url` isn't indexed anyway, only `url_hash` is. Index condition pushdown doesn't help either, because it only applies to columns inside the index.
  - `gsc_clicks > 0` and `ga4_outbound_clicks > 0` are not in any index.
  - So all three are checked on each fetched row. They are what make the result small: most GSC rows have 0 clicks.
- **The OR'd source conditions** filter nothing at the index level. Both enum values are accepted, and the click thresholds are what select rows. They make the plan neither better nor worse.
- **`GROUP BY url`:** `Using temporary`. Only the rows that pass the filter go into the temp table: product-page rows with at least one click, about 100-300 rows. That is a small in-memory TempTable. MySQL 8 doesn't sort for `GROUP BY`, so there is no filesort either.
- **Size of the slice:**
  - GSC is paginated (`GoogleSearchConsoleService.php:85-99`). It writes one row per URL with at least one impression per day, so at most roughly the tenant's indexed page count, and fewer in practice.
  - GA4 writes at most 500 landing rows plus 500 click rows per day, merged by URL (`GoogleAnalyticsService.php:73,145`). On these sites the real numbers are tens.
  - Over 28 days that is about 10k-30k rows realistically, about 70k at the ceiling.
  - Rows are inserted in date order, so the last 28 days sit together at the end of the clustered index. The nightly upserts and the dashboard widgets keep those pages warm. Expect tens of milliseconds.
- **To confirm on prod (read-only, MySQL 8.0.18+ for `EXPLAIN ANALYZE`):**
  ```sql
  EXPLAIN ANALYZE
  SELECT url, SUM(CASE WHEN source = 'gsc' THEN gsc_clicks ELSE ga4_outbound_clicks END) AS clicks
  FROM seo_metrics
  WHERE tenant_id = '<tenant id>'
    AND metric_date >= CURDATE() - INTERVAL 28 DAY
    AND url LIKE '%/product/%'
    AND ((source = 'gsc' AND gsc_clicks > 0) OR (source = 'ga4' AND ga4_outbound_clicks > 0))
  GROUP BY url;
  ```
  Expected: `Index range scan on seo_metrics using idx_tenant_date` (or `idx_tenant_source_date`), then a `Filter`, then `Aggregate using temporary table`. The `rows=` count on the range scan is the cost. While it stays under ~100k there is nothing to do.

## Memory
Everything loaded into PHP is bounded and small:
- about 6 landing pages and 2 comparison pages;
- a few hundred grouped `seo_metrics` rows;
- a plucked `slug => id` map;
- at most 500 `ProductOffer` plus at most ~210 `Product` models (about 150 rows in total today across both tenants' runs);
- a JSON response of at most 500 rows, about 100 KB at worst.

The PHP work (`parse_url` and `basename` per row, a two-key `sortBy` over at most a few hundred slugs) takes microseconds.

## Critical Issues
None.

## High Priority
None.

## Medium
None.

## Low
| Issue | Location | Impact | Fix |
|-------|----------|--------|-----|
| `seo_metrics` reads the tenant's full 28-day slice (one primary-key lookup per row) to keep the few rows with clicks. The leading-wildcard `LIKE` and the click columns can't be checked from an index. | `BuildWeeklyRescanList.php:137-146` | ~10k-30k rows read, tens of ms, 2 requests a week. Not measurable from the extension, whose run takes ~22 min at ≈9 s per offer. | **None.** The only index that would avoid the lookups is a covering one, `(tenant_id, metric_date, source, gsc_clicks, ga4_outbound_clicks, url)`. It would carry `url VARCHAR(500)` (up to 2,000 bytes per entry in utf8mb4) on a table that takes a few thousand upserts every night, to save tens of ms twice a week. Not worth it. |
| The 150 cap is applied in PHP after every clicked slug has been grouped, looked up in `products`, and sorted. The grouped result and the `slug IN (...)` list grow with the number of clicked products, not with the cap. | `:155-175` (cap at `:173`) | Today ~60-100 slugs: nothing. It would matter only at thousands of clicked products (a big IN list, thousands of grouped rows). | None now. If traffic ever grows 20-50×, move the ranking into SQL (`ORDER BY clicks DESC LIMIT` on a grouped subquery keyed by the extracted slug). Don't do it pre-emptively. |
| The aggregate result is hydrated as `SeoMetric` models, with casts and model boot, even though only `url` and `clicks` are read. | `:137-147` | A few hundred models, well under 1 ms. | Optional: `->toBase()` before `->get()` returns plain `stdClass` rows; the closure would then take `object $row`. Only worth doing if the file is touched for another reason. |
| Test cost: the cap test loops 151 times, and each pass does a Brand insert (`ProductFactory.php:22` creates one per product), a Product, an Offer and 2 `SeoMetric` inserts. That is about 755 inserts with model events. | `tests/Feature/RescanListControllerTest.php:663-675` | Estimated well under 1 s on sqlite `:memory:` inside the `RefreshDatabase` transaction (not measured: no shell). The other new T4 tests create fewer than 10 rows each. `Tenant::create` is cheap because `TenantCreated` has no listeners (`TenancyServiceProvider.php:23`). | Optional, only if the suite gets slow. Pass `'brand_id' => null` (the column is nullable since `2026_03_07_133307`) to skip 151 Brand inserts. Drop the second-day GSC row (`:673`) to save 151 more. As written, that row doesn't prove summing anyway: product 1 has the fewest clicks with or without it (1 vs 2, 2 vs 3, ...). If summing needs proof, add one product whose two rows only beat the cut line together. Together that removes about 300 of the ~755 inserts (~40%). |

## Caching Recommendations
| Data | Current | Recommended TTL | Expected Gain |
|------|---------|-----------------|---------------|
| `scope=picks` work-list | not cached | **do not cache** | None. The extension fetches it once per run (`chrome_extension/popup.js:351`). Each tenant asks about once a week, days apart, so a cache would almost never be hit. A hit would also be wrong: the list is ordered by `health_checked_at`, which the previous run has just moved forward, and the click window rolls daily. Caching would add invalidation risk for zero gain. |
| Clicked-product ids (`seo_metrics` aggregate) | not cached | **do not cache** | Same reason. The source data only changes once a night, but it is read twice a week, so there is nothing to reuse. |

## Index Recommendations
**None.** Every query already reaches its rows through a `tenant_id`-first index (table above). The candidates I considered and rejected:
- the covering `seo_metrics` index above (cost and benefit as stated);
- a functional index on `COALESCE(health_checked_at, updated_at)` for `product_offers`: after the `product_id` lookups the sort is over ~95 rows today (~250 at the full cap), so an index can't speed up a sort that already fits in memory;
- a `(tenant_id, product_id)` index on `product_offers`: `product_id` alone already narrows the rows to about 1-3 per product. The extra `tenant_id` check is a security filter, not a selectivity gain.

## Outside performance scope (for the code reviewer, not counted above)
| Suggested severity | Issue | Location | Fix |
|---|---|---|---|
| Medium (correctness) | **Undefined array key → 500 for the whole run.** The slugs come back from MySQL (`pluck('id','slug')`, `:165`). The prod collation is `utf8mb4_unicode_ci` (`config/database.php:56`), which is case-insensitive, so a URL slug `Some-Slug` matches the stored `some-slug`. The sort comparator then reads `$clicksBySlug['some-slug']` (`:170`), but that key was never written: it was stored as `Some-Slug` at `:151`. PHP raises an "Undefined array key" warning, Laravel turns it into an `ErrorException`, and the response is a 500. The case is reachable: `Route::get('/product/{product:slug}')` (`routes/web.php:29`) serves mixed-case paths with 200 through the same collation, and GA4 records the path as the browser typed it. One such click would block the weekly run until it ages out of the 28-day window. The sqlite tests can't catch it, because sqlite's `=`/`IN` is case-sensitive: the same sqlite-vs-MySQL gap as Spec 030 §B1. | `BuildWeeklyRescanList.php:148-151, 170` | `strtolower()` the slug at `:148`. Stored slugs come from `Str::slug`, so they are lowercase, and lowercasing also merges the clicks of case variants. As a fallback, use `?? 0` in the comparator. |
| Low (correctness) | The 500-row cap cuts by staleness (`COALESCE(...) ASC`, `:52-53`), not by the pick → comparison → clicked priority. The spec says "cap at 150 so picks and comparison products are never pushed past the 500-row cap", but that holds only while clicked products average under about 2.8 offers each: (500 − ~85 pick and comparison rows) / 150. Today it's ~1.1 (c2d: 46 offers for 43 products), so even a full 150 clicked products would make only ~250 rows. Safe now, and the next run catches anything cut, because cut rows are the recently checked ones. | `:48-54` | None now. If the union ever gets near 500, cap clicked *offers* rather than products, or fetch the three groups in priority order. |
