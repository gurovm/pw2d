# Review: Spec 031 T4 — wider weekly rescan list (clicked product pages + comparison pages)
**Date:** 2026-11-27
**Status:** Needs changes (1 high: a one-line fix before `/deploy`)

**Scope:** `app/Actions/BuildWeeklyRescanList.php` (new), `app/Http/Controllers/Api/OfferIngestionController.php`, `tests/Feature/RescanListControllerTest.php`, checked against `docs/specs/031-content-maintenance-cadence.md` § "2026-11-27 — Wider weekly run … (T4)".

**Limits of this review:** the reviewer had no shell, so it could not run `git diff` or `php artisan test`. It reviewed the working-tree files as they are now. It rebuilt the removed controller code (`picksScopeOffers()` / `pickProductSlugs()`) from spec §T1 and `docs/questions.md:53-61`. Note: `composer.lock` pins **Laravel 12.56 / PHPUnit 11.5.55**, not Laravel 11 as CLAUDE.md says.

**Severity counts:** critical 0 · high 1 · medium 2 · low 6

---

## Critical Issues (must fix)

None. No cross-tenant data leak: every query is tenant-filtered (`BuildWeeklyRescanList.php:49,84,111,138,161`), and the result rows come only from this tenant's `product_offers`.

## High

### H1. A mixed-case product URL in `seo_metrics` makes the whole weekly list return HTTP 500 on MySQL. The tests can't see it.
`app/Actions/BuildWeeklyRescanList.php:148-151` (keys `$clicksBySlug` by the raw URL slug), `:164-165` (`whereIn('slug', …)->pluck('id','slug')`), `:170` (`$clicksBySlug[$b] <=> $clicksBySlug[$a]`)

- On prod, `products.slug` uses `utf8mb4_unicode_ci` (`config/database.php:56`). So `whereIn('slug', ['Foo-Bar'])` matches the row `foo-bar`. `pluck('id','slug')` then keys the result by the database value `foo-bar`.
- The sort comparator reads `$clicksBySlug['foo-bar']`. That key doesn't exist, because the PHP array was keyed `Foo-Bar`. PHP raises an E_WARNING. Laravel sets `error_reporting(-1)` and turns every non-deprecation error into an `ErrorException` (`vendor/laravel/framework/src/Illuminate/Foundation/Bootstrap/HandleExceptions.php:47,71-77`). `uasort` compares every element at least once once there are 2 or more (60 today), so this always happens.
- `GROUP BY url` (`:145`) is also case-insensitive on MySQL. Even when `/product/foo-bar` and `/product/Foo-Bar` both exist, MySQL may pick `Foo-Bar` to represent the group.
- **How it happens:** the route `/product/{product:slug}` (`routes/web.php:29`) resolves case-insensitively on MySQL, and nothing redirects mixed-case paths to lowercase. GA4 stores `pagePath` exactly as requested (`app/Services/Seo/GoogleAnalyticsService.php:131,157-158`; `app/Actions/Seo/PullGa4Metrics.php:161`).
- **Failure scenario:** someone opens `https://coffee2decide.com/product/Breville-Barista-Express-…` (a typed link, a forum post, or a link from an AI answer with changed capitals) and clicks a store button. The next GA4 pull writes that path with `ga4_outbound_clicks = 1`. From then on, "Verify Live Picks" shows `API Error: HTTP 500` for that tenant until the row ages out of the 28-day window. Any visitor can trigger this, on purpose or by accident.
- **Why the tests pass anyway:** on sqlite, `IN` uses BINARY collation. The mixed-case slug just fails to match and the product is silently dropped, with no crash. This is the same "behaves differently on MySQL" class as the Spec 030 §B1 lesson.
- **Fix:** at `:148`, lowercase the slug before using it as a key: `$slug = strtolower(basename((string) parse_url($row->url, PHP_URL_PATH)));`. In the comparator, look keys up defensively (`$clicksBySlug[strtolower((string) $b)] ?? 0`). Add a test with a GA4 path `/product/Clicked-Product` for a product slugged `clicked-product`, expecting the product to be included. That test fails on sqlite today, so it pins the fix.
- **Prod check (read-only):** `SELECT url FROM seo_metrics WHERE url LIKE '%/product/%' AND CAST(url AS BINARY) <> LOWER(url) AND metric_date >= CURDATE() - INTERVAL 28 DAY;`

## Medium

### M1. The 500-row cap doesn't protect picks. When the list overflows, picks are the first rows cut, with no warning.
`BuildWeeklyRescanList.php:52-53` (ordering + `limit(500)`), docblock `:17-23` ("in priority order")

- The spec gives the 150-product cap a reason: "so picks and comparison products are never pushed past the 500-row cap". The code doesn't enforce that. The cap counts **products**, but the 500 limit counts **offers**, and the final order is staleness only.
- Every walk stamps `health_checked_at` (`app/Services/ListingHealthService.php:49,110,120,144`). Picks are walked every week, so they are the *freshest* rows and sort *last*. When picks + comparison products + 150 clicked products × offers-per-product goes over 500, the rows cut are last week's picks, not the low-priority clicked products.
- **Failure scenario:** c2d's clicked set grows to 150 espresso machines with about 3 stores each (450 offers) plus about 80 pick offers. The run walks 500 rows, the summary says "updated 500 · flagged 0", and no pick is verified that week. Nothing in the response or logs says rows were dropped. Coverage only rotates back the following week.
- This is latent, not live: today it's about 150 rows. The docblock's "in priority order" only describes which slug wins, not which rows survive the cap.
- **Fix, owner's choice:**
  - (a) Fetch the pick + comparison offers without a limit and give the clicked offers only the remaining `500 - n` slots.
  - (b) At minimum, `Log::warning` when the union has more than 500 offers, and add a test with more than 500 offers.
  - Neither changes the extension contract.

### M2. The cross-tenant clicks test can't fail if the `seo_metrics` tenant filter is removed.
`tests/Feature/RescanListControllerTest.php:562-592`; the filter it should pin is at `BuildWeeklyRescanList.php:138`

- The spec singles out that filter: "the model has **no** `BelongsToTenant`, so scope explicitly". But the test gives the two tenants **different** slugs (`tenant-a-product`, `tenant-b-product`). Without the filter, tenant B's slug still matches no tenant-A product (explicit filter at `:161` plus the `BelongsToTenant` scope), so the test stays green.
- Product slugs are only unique **per tenant** (`database/migrations/2026_03_21_120000_add_tenant_id_to_core_tables.php:47-48`). Two tenants can legally share a slug, for example the same ASIN imported into both.
- **What it fails to see:** tenant B's traffic pulling tenant A's same-slug product into A's list and taking a slot in A's 150 cap.
- **Fix:** give both tenants a product with slug `shared-slug`, put clicks only on B, and assert that A's list does not contain A's `shared-slug` offer.

## Low

### L1. The cap test doesn't pin how products are ranked.
`tests/Feature/RescanListControllerTest.php:656-681`

- Clicks rise with creation order (product *i* gets *i*+1 clicks), so product 1 is both the lowest-clicked and the lowest id. An implementation that ranks by `id DESC` (newest first) would pass.
- The "split across two days to exercise summing" setup only tests the SQL `SUM` within one URL. The PHP step that adds clicks across URLs (`:151`: GSC full URL + GA4 bare path for the same slug) is never tested. Replacing `+` with `=` there, or ranking on GSC clicks only, would pass every test.
- **Fix:** give the lowest-id product the *most* clicks, and give one product its clicks split across GSC and GA4 so that only the summed total keeps it in the top 150.

### L2. Missing tests for precedence and boundaries.
Test 7 (`:635-654`) only shows a pick beating both a comparison page and a click. Swapping the order of `vsPageProductSlugs()` and the clicked set (`:41-42`) would not fail any test, even though comparison+clicked products would then lose their `vs/` slug. Also untested:
- the comparison-page tie-break when one product is on two pages (`orderBy('slug')`, `:112`);
- a click exactly 28 days ago (included under `>=`);
- that ordering is global across the three sets. The only ordering test (`:311`) uses picks only, so an implementation that concatenated picks, then comparison, then clicked rows would pass.

### L3. The comparison-page test depends on how tied rows happen to be ordered.
`tests/Feature/RescanListControllerTest.php:627`

`assertSame` on an associative array also compares key order. That order comes from `COALESCE(health_checked_at, updated_at)`, and the four offers are created within the same second, so they tie. It's stable on sqlite today, but nothing guarantees it. Use `assertEquals` (key/value match, order ignored) or `ksort` both sides.

### L4. `handle(?string $tenantId)` doesn't match the spec's `handle(string $tenantId)`.
`BuildWeeklyRescanList.php:37`

The change is justified: the pre-existing tenant-less picks tests (spec test 9) would hit a `TypeError` under `strict_types` with a non-nullable parameter. Confirmed: `where('tenant_id', null)` compiles to `IS NULL` (`vendor/laravel/framework/src/Illuminate/Database/Query/Builder.php:936-938`). That matches only rows with no tenant, never another tenant's rows. A null tenant can't happen in production, because `InitializeTenancyFromPayload` returns 422 when there's no `X-Tenant-Id` (`app/Http/Middleware/InitializeTenancyFromPayload.php:26-28`). Record the deviation in the spec's File-structure bullet.

### L5. Copied logic, and an unguarded `basename(parse_url())`.
- The `COALESCE` ordering, the `limit(500)`, `asin` extraction and the row shape now live in two classes (`OfferIngestionController.php:119-131` and `BuildWeeklyRescanList.php:52-64`). The 2026-08-16 review already suggested one shared work-list query object.
- `:61` calls `basename(parse_url($offer->url, PHP_URL_PATH))` without the `(string)` cast used at `:148`. Under `declare(strict_types=1)`, a path-less offer URL (`parse_url` returns null) throws a `TypeError` and fails the whole list. This was already true and the controller has the same line (`:129`), but the same file now handles it both ways. Cast at `:61` too.

### L6. Nits
- The test file now mixes `/** @test */` (`:92` onward) and `#[Test]` (`:518` onward). PHPUnit 11.5 deprecates doc-comment metadata, so converting the whole file in one pass would keep it consistent.
- Controller docblock line 88 isn't wrapped like its neighbours.
- `$i === 1 && $lowestId = $product->id;` (`:674`) uses `&&` to set a variable; a plain `if` reads better.
- Observation, no change needed: the 150 cap is applied before the union, so a pick or comparison product that also has clicks uses a clicked slot. This follows the spec literally and costs about 4 slots today.

---

## Spec conformance

| Spec item | Status |
|---|---|
| Same URL, parameters, auth, row shape, ordering, 500 cap | Yes (`:48-64`). The extension reads exactly `offer_id, product_id, category_id, url, asin, last_scanned_at, landing_page_slug` (`chrome_extension/background.js:75,482-493`). A null slug is skipped (`background.js:295-296`). The popup preflight is unchanged (`popup.js:348-403`). **No extension change needed.** |
| Picks: rule unchanged, any status, first slug ASC | Yes (`:79-98`; `??` uses isset semantics, so a malformed pick element can't warn) |
| Comparison products, any status, `vs/{slug}` | Yes (`:106-123`) |
| Clicks: tenant, `>= today−28`, `LIKE '%/product/%'`, gsc/ga4 click > 0, slug via `basename(parse_url())`, summed in PHP | Yes (`:137-153`), apart from H1. Uses `idx_tenant_date` (`2026_04_11_130000_create_seo_metrics_table.php:41`). |
| Live = `is_ignored=false` and `category_id` not null | Yes (`:162-163`). Matches `ProductCompare::mount()` (410/404, `app/Livewire/ProductCompare.php:460-464`). |
| Rank by GSC + GA4 clicks, cap 150, `landing_page_slug` null | Yes (`:167-175`). See M1 on the reasoning for the cap. |
| Each product once, priority pick > comparison > clicked | Yes (`:40-42`, array `+` keeps the left-hand value) |
| `handle(string)` | Deviation: `?string` (L4, justified) |
| Controller delegates; `picksScopeOffers`/`pickProductSlugs` removed | Yes (`OfferIngestionController.php:93-110`) |
| One query per set, no N+1 | Yes: landing pages, comparison pages, seo_metrics, products, offers, plus one eager load (`product:id,category_id`) |
| Tests 1–9 | All present (`:518-681`). Gaps: M2, L1, L2. |

## Framework behaviour verified in `vendor/`

- `where($col, null)` compiles to `whereNull` (`Illuminate/Database/Query/Builder.php:936-938`).
- `sortBy([closure, closure])`: `is_array && !is_callable` routes to `sortByMany` (`Illuminate/Collections/Collection.php:1588-1589`). Each closure goes through `Arr::wrap` (`Arr.php:1304-1311`) and is called as `$prop($a, $b)`. A result of 0 falls through to the next comparator (`Collection.php:1627-1666`). Since `uasort` keeps keys, `take()` then `values()` is correct.
- `selectRaw` bindings go into the `select` bucket (`Builder.php:348-354`), and the buckets are flattened in order select, from, join, where, … (`:79-89`, `:4531-4533`). So the `'gsc'` binding lines up with the first `?` in the SQL whatever order the methods are called in.
- `get()` keeps the columns `selectRaw` set: `onceWithColumns` only applies `['*']` when no columns are set (`Builder.php:3487-3489,4072-4078`), and `addSelect` sets them (`:460-477`).
- Warnings become `ErrorException` (`Foundation/Bootstrap/HandleExceptions.php:47,71-77`). This is the mechanism behind H1.

## Praise (what was done well)

- Moving the picks logic into an action follows the standards. The controller method is now a thin dispatcher.
- Defence in depth on tenancy: an explicit `tenant_id` filter on all five queries, including `seo_metrics`, which has no tenant trait, with the reason written in the class docblock.
- `array_map('strval', …)` at `:164` stops numeric-looking slugs (which PHP turns into integer keys) from becoming integer bindings, which would make MySQL compare strings as numbers. A subtle catch.
- Liveness is filtered *before* the cap, so dead or ignored slugs can't use up the 150 slots.
- Deterministic tie-breaks everywhere: slug ASC for picks and comparison pages, slug ASC after clicks for ranking.
- Using clicks rather than impressions keeps bot query bursts out without an extra rule, and the code says why.
- Tests 3 and 5 are good negative tests: each excluded product is excluded for exactly one reason, so removing either filter turns the test red.
