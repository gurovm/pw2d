# Lessons Learned

Living document of quirks, gotchas, and mistakes worth not repeating. Add new entries at the top with the date.

---

## 2026-11-08 — Said a Gemini outage blocks guide rebuilds; rebuilds have been written in-session since 07-04

Gemini returned 402 (prepaid credits depleted) and the architect told the owner it "blocks imports, every rebuild and price patch". It doesn't: by the owner's 07-04 decision (memory `claude-vs-pipeline-division`) only the per-request and per-product loops run on Gemini (site search, compare chat, import scoring and matching); guides and VS pages are drafted in-session and saved by script (the 11-01 keyboards guide, `pw2d:vs-pages:save`), and import scoring has the in-session fallback (`docs/ops/bouncer-session.md`). The owner's next question ("can the subscription do this?") exposed it. **Rule:** before saying an outage blocks a task, name the code path that does the task today (the last run's summary or script) — not the one it used to use.

## 2026-11-07 — Told the owner to "turn on the VPN" for a failure the VPN had nothing to do with

PostHog failed with a certificate mismatch, the DNS showed a Bezeq block page, and the architect handed the owner
"turn on the VPN" because the VPN appears in another lesson (the extension's). The owner corrected it. Two checks would
have settled it: the 11-02 transcript ran the same read from the same Mac, and `dig @1.1.1.1` got the same block page,
so the line intercepts DNS and the VPN was never the variable. **Rule:** before telling the owner how to fix an access
failure, find the last run that worked (transcripts in `~/.claude/projects/…/*.jsonl` show the exact command and date),
name what differs, and test that one thing. Extends 2026-09-21: an untested cause is a claim too. Same session, smaller:
the architect placed the filter "in the Bezeq router or Bezeq's network" while the Mac's first hop was the Deco mesh it
had just identified, and that's where it was. List every hop on the path as a candidate.

---

## 2026-10-29 — Proposed a picker fix on a stale column; the owner approved it before the trace caught it

The NuPhy Air75 HE pick read `stock_status = out_of_stock` with no `unavailable` flag, and the architect told the owner
"the picker accepts out-of-stock keyboards" and proposed a rule change, which the owner approved. Tracing it before
briefing the builder showed the opposite: the extension sends **no price** from any page that says "out of stock", and
the offer had a $129.95 price from today's sweep. So the latest scan saw a buyable page, and `out_of_stock` was a
leftover, because ingestion keeps the previous `stock_status` when a payload omits it. **Rule:** before calling a
record wrong because of a status column, trace how that column is written (including any keep-the-previous-value
fallback) and check it against the other fields of the same latest write. Do that trace before proposing the fix to
the owner, not after the owner approves it.

---

## 2026-10-24 — Diagnosed extension errors from a browser that does not see what the extension sees

Two of the picks run's three Amazon errors (Breville Bambino, Kinesis Advantage360) were opened in the Claude-in-Chrome
tab, which showed no buy box, only "See Similar Items" for an Israel delivery address, and the architect began to read
that as "the extension fails on items that don't ship to Israel" and to suspect the `high_price` flags too. The owner
runs the extension **through a US VPN in a logged-out Chrome**; the Claude-in-Chrome tab is the owner's **logged-in
profile, delivering to Rishon Lezion**. Different vantage point, different page. **Rule:** a store page read from the
Claude-in-Chrome tab says nothing about what the extension read. To diagnose an extension error, re-run that offer in
the owner's VPN profile (or ask the owner to open it there); don't build a theory from a different session.

---

## 2026-10-19 — A rescan never recalculated price bands: `wasChanged()` read after a second save, tests without the client's payload

`OfferIngestionService` gated the tier recalc on `$offer->wasChanged('scraped_price')`, checked after
`ListingHealthService::apply()` had saved the same offer again (`health_checked_at`). `wasChanged()` reflects only
the **last** save, so the check was always false: 167 rescans on 10-15, zero recalcs; 27 products in the wrong band,
one of them holding a guide's Best Budget slot at $394. The A4 tests sent no `condition`, so `apply()` returned early
and they passed for two months. The 10-15 todo note had also diagnosed it as "rescans never dispatch" without reading
the dispatch code, and proposed a fix for a path that already existed.

**Rule:** capture `wasChanged()` / `getChanges()` right after the save you mean, before any call that may save the
model again. Tests for an endpoint send the payload the real client sends (here: `condition` is always present on a
verified page). And a diagnosis in a note is a claim: read the code path before specifying its fix.

---

## 2026-10-15 — Two of our own shell scripts failed silently: a watcher that never fired, a todo edit that cut two lines

The wait loop did `out=$(ssh … mysql -N …); set -- $out` and compared `$1`/`$2`. The Bash tool runs **zsh**, which does
not split an unquoted `$out`, so `$1` held both numbers and the "done" branch never matched; the owner waited and
asked whether the import was stuck. **Rule:** in watcher loops, have the remote side print one decision word
(`SELECT IF(… = 0, 'DONE', 'BUSY')`) and compare that, or use `${=out}`; and check the queue by hand once if a
watcher is silent longer than the job should take.

Same day, a Python edit of `todo.md` computed a slice index, then ran `str.replace()` on the text, then sliced with the
stale index: two task lines were fused mid-word and committed twice before `/summary` noticed. **Rule:** edit task files
line by line with an assert on each target (or the Edit tool), never mix index slicing with replacement, and read
`git diff` of the file before committing it.

---

## 2026-10-15 — robots.txt served the right text with a 404 status for months

`routes/web.php` even warned that nginx might bypass the route, and said to verify with `curl … | grep Sitemap`. That
check reads the body only — and the body was right, because nginx's `error_page 404 /index.php` let Laravel render it
while keeping the 404 status. Google treats a 404 robots.txt as absent. Found only by grouping real Googlebot requests
by status. **Rule:** verify an endpoint with its status code (`curl -s -o /dev/null -w '%{http_code}'`), never by
grepping the body alone.

---

## 2026-10-05 — Headless screenshots lie about layout; a "last 30 days" figure is only as long as the tracking

Judging the coffee home page from headless-Chrome shots: a 2,400 px-tall window turned the hero's `min-height: 65vh`
into ~1,500 px of blank space, and a 390 px window rendered at headless desktop Chrome's minimum width, cutting text
off. Both looked like defects; neither was. In the same session a referrer query labelled "last 30 days" covered
~14, because c2d was tracked only from 09-21. **Rule:** shoot design screenshots at a real viewport (1440×900, a
phone via the Chrome extension or device emulation) and check `vh`/viewport CSS before calling anything broken; and
state a figure's window from when the tracking began, not from the query's interval.

---

## 2026-08-10 — Raw SQL against a JSON column must be reasoned about on MySQL separately; sqlite doesn't reproduce MySQL's JSON normalization

**Symptom:** `AuditLandingPageFreshnessJob::dispatchForProduct()` used `whereRaw('picks LIKE ?', ['%"product_id":' . $id . ',%'])` against `landing_pages.picks`, a native MySQL `json` column. Every test passed on sqlite. In production, the instant freshness-audit path (observer ignore-flip/detach/delete, `high_price` flag) would have dispatched **zero jobs** — only the nightly command would ever have caught staleness.

**Root cause:** MySQL stores JSON in an internal binary format and re-serializes it to a **normalized** string (spaces after every `:`/`,`) when coercing a `json` column to text for `LIKE`. The space-free pattern (`Laravel's raw json_encode` output) never matches. sqlite's `json()` column type is backed by plain `TEXT`, storing Laravel's exact space-free `json_encode()` output — so the space-free `LIKE` pattern matches perfectly in every test run, hiding the bug completely.

**Fix (Spec 029/030 audit fixes, 2026-08-10):** dropped the raw SQL containment entirely — load the tenant's own landing pages (bounded, a dozen-ish rows) and filter with a PHP `Collection::filter()`/`contains()` closure instead. Identical behavior on every connection, and now directly unit-testable (assert against a picks array) instead of requiring a live MySQL smoke test.

**Rule going forward:** any raw SQL fragment that touches a `json`-cast column (`LIKE`, string comparison, etc.) must be reasoned about — or smoke-tested — against MySQL specifically. A passing sqlite suite proves nothing about that fragment's behavior on the production database engine. Prefer filtering in PHP over a bounded result set, or a verified `whereJsonContains()`, over any raw string-matching against a JSON column.

---

## 2026-08-10 — `foreach ($arr['key'] ?? [] as &$item)` silently iterates a temporary copy, not the real array

**Symptom:** `EditLandingPage::mutateFormDataBeforeSave()` tried to restore stripped-by-dehydration keys (`product_id`, `role`, `est_price_snapshot`) into `$data['picks']` via:
```php
foreach ($data['picks'] ?? [] as $i => &$pick) {
    $pick['product_id'] = $stored[$i]['product_id'] ?? null;
    // ...
}
```
This ran without error, and a debug `Log::info()` right before the loop confirmed `$data['picks']` and `$stored` both had the expected shape — but the SAVED record's `picks` column came back with the restored keys **still missing**, as if the loop body never executed (it did — the mutation just never reached `$data`).

**Root cause:** `$data['picks'] ?? []` is an *expression*, not a plain variable/array-element lvalue. When the left operand of `??` is set (the common case here), PHP still evaluates the whole `??` expression to produce its result — and a by-reference `foreach` over an expression's result binds `&$pick` to elements of a **temporary array**, not to `$data['picks']` itself. Every assignment through `$pick` silently vanished with the temporary.

**Fix:** never combine `??`/ternaries with a by-reference `foreach`. Guard explicitly and iterate the real lvalue:
```php
if (isset($data['picks']) && is_array($data['picks'])) {
    foreach ($data['picks'] as $i => &$pick) {
        $pick['product_id'] = $stored[$i]['product_id'] ?? null;
    }
    unset($pick);
}
```
**Impact if ignored:** the bug is a pure no-op with zero errors/warnings — the exact shape of bug that only surfaces as a downstream data-integrity assertion failure (or, in prod, a silent feature that never actually did anything). Reviewed code that does `foreach ($x ?? [] as &$y)` anywhere in the codebase should be treated as suspect.

---

## 2026-06-19 — No bare `const`/`let` in Alpine `x-init`; republish Livewire assets after composer bumps

**Symptom:** A new compare-page Customize drawer (Spec 025) never auto-opened. Console showed two errors:
`Livewire: The published Livewire assets are out of date` and
`Alpine Expression Error: Unexpected token 'const'` pointing at an `x-init` that began with
`const AUTO_OPEN_KEY = '...'`. The syntax error **aborted the entire `x-init`**, so nothing inside ran
(the auto-open dispatch never fired — even in a fresh incognito session, which ruled out the
sessionStorage guard).

**Two compounding root causes:**
1. **Stale published Livewire assets.** Prod had `public/vendor/livewire/livewire.js` published once long ago
   and never refreshed; a later `composer install` bumped Livewire (to v3.7.15) but not the published JS.
   The stale `livewire.js` bundles an **older Alpine** that evaluates `x-init` by wrapping it as
   `return (<expr>)`. `return (const ... )` is a syntax error.
2. **A lexical declaration at the top of an `x-init` expression.** Even on newer Alpine this is fragile;
   `x-init` is an *expression* slot, not a statement block.

**Fixes:**
- **Never put a bare `const`/`let`/statement at the top of `x-init`.** Put the logic in an `x-data`
  *method* and call it: `x-data="{ ..., initAutoOpen() { let key = ...; ... } }" x-init="initAutoOpen()"`.
  Function bodies allow `let`/statements on *any* Alpine version — version-proof. (Inside the method use
  `this.someState` to mutate x-data.)
- **Always republish Livewire assets on deploy:** `php artisan vendor:publish --tag=livewire:assets --force`.
  Added as a step to `.claude/commands/deploy.md` (after `composer install`). Idempotent, cheap; prevents
  the stale-asset class of Alpine breakage (which can silently break *any* Alpine directive, not just this one).

**Coverage gap that let it ship:** PHPUnit / `Livewire::test()` / `$this->get()` render HTML but **never
execute Alpine JS**, so this class of runtime bug is invisible to the test suite — exactly how it reached
prod with a green suite. When a change touches Alpine `x-init`/`x-data` logic, **manually load the page and
watch the browser console**; the automated suite cannot vouch for JS behaviour. (The project has no Dusk/
browser tests; if Alpine logic grows, that's the gap to close.)

**Impact if ignored:** a single malformed `x-init` (or a stale `livewire.js`) silently disables Alpine
behaviour site-wide with only a console error to show for it — no PHP error, no failing test, no 500.

---

## 2026-04-11 — Always re-fetch after `Tenant::create()` with a string PK

**Symptom:** `Tenant::create(['id' => 'acme', ...])` returns a `Tenant` object whose `$id` attribute is the sqlite rowid (`'1'`), not `'acme'`. The row in the DB is stored correctly — `Tenant::find('acme')` returns it — but the in-memory object from `create()` is corrupt. Downstream, `tenancy()->initialize($corruptTenant)` uses the wrong key, and every `BelongsToTenant` child insert fails with `FOREIGN KEY constraint failed (tenant_id = '1')`.

**Discovered during:** Spec 015 (SEO Phase 1) test suite, where 10+ tests created a test tenant and then tried to create Category/Product factories under it. All failed with FK violations on `tenant_id`.

**Root cause:** `Stancl\Tenancy\Database\Concerns\GeneratesIds::getIncrementing()` unconditionally overrides Eloquent's `$incrementing` property. Even when a subclass explicitly declares `public $incrementing = false`, the trait returns `!app()->bound(UniqueIdentifierGenerator::class)`. Since pw2d's `config/tenancy.php` has `'id_generator' => null`, the generator is never bound, so `getIncrementing()` returns `true`. Laravel's `performInsert()` then calls `lastInsertId()` and overwrites the model's primary key with the sqlite rowid. Full analysis at [docs/bug-reports/stancl-tenancy-pk-leak.md](bug-reports/stancl-tenancy-pk-leak.md).

**Workaround (use everywhere):**

```php
// ❌ Broken — $tenant->id is '1', not 'acme'
$tenant = Tenant::create(['id' => 'acme', 'name' => 'Acme']);
tenancy()->initialize($tenant);

// ✅ Correct — re-fetch after create
Tenant::create(['id' => 'acme', 'name' => 'Acme']);
$tenant = Tenant::find('acme');
tenancy()->initialize($tenant);
```

Already in use in `tests/Feature/SitemapCursorTest.php` and all `tests/Feature/Seo/*Test.php` setup methods. When adding a new tenant-aware test, copy from those.

**Follow-up:** Upstream bug report prepared at [docs/bug-reports/stancl-tenancy-pk-leak.md](bug-reports/stancl-tenancy-pk-leak.md). Michael to file at https://github.com/archtechx/tenancy/issues/new and update this entry with the issue URL once filed. F4 in `docs/tasks/todo.md` proposes a shared `InitializesTestTenant` trait to DRY up the workaround across test files.

**Impact if ignored:** Every new test that uses `Tenant::create()` directly and uses the returned object will fail with confusing FK errors. The error message never mentions the real cause — you see "tenant_id = '1' violates FK" and spend hours debugging a non-bug in your own code.

## 2026-08-22 — Relaying a sub-agent's reasoning without verifying it

The builder justified omitting `BelongsToTenant` from `AiUsage` with a claim that sounded better than
the spec's own instruction, and the architect relayed it to the owner as "better than mine" without
checking it. Three audit agents then independently found it was backwards: the trait stamps `tenant_id`
only `if (tenancy()->initialized)` — the same condition that makes `tenant('id')` return null — so on
the queue path both produce an identical NULL. The reasoning was confident, plausible, cited a real
precedent (`SeoMetric`), and was wrong on the one axis that mattered: that precedent's column is
NOT NULL and its writers take the tenant as an argument.

**Rule:** when a sub-agent's report contradicts or "improves on" the spec, verify the claim against the
actual source before relaying it. It took two greps. Verify the *mechanism*, not the plausibility.

**Second-order lesson, worth more:** the acceptance query in Spec 037 §2 T1 (`GROUP BY purpose`) could
not have detected the defect — no tenant column, so it aggregates over the NULL bucket and returns
plausible numbers. When writing an acceptance criterion, ask what failure it would *fail to see*.

## 2026-08-28 — A "leave it alone" rationale in a spec is a claim; verify it like any other

Spec 038 B3 told the builder to clear the stuck `pending_ai` status for brand-new products only, and gave
a reason: an existing product "may have a job in flight". The reviewer checked the mechanism: the job
overwrites `status` on every outcome (`ProcessPendingProduct.php:81/:153/:182/:236`), so clearing it can
never strand anything — and `ProductImportController:134` re-writes `pending_ai` on every re-import, so
the excluded path recreated the exact bug the migration was clearing. The builder, correctly following
the spec, then wrote a test that *pinned the bug as intended behaviour*.

**Rule:** when a spec scopes something *out* with a safety argument, that argument is a mechanism claim
and needs the same two-grep verification as anything a sub-agent reports (see 2026-08-22 entry). An
unverified exclusion is worse than an unverified inclusion — it ships with a test defending it.

## 2026-08-28 — `/deploy` restarted php-fpm but not the queue workers

The deploy sequence restarted php-fpm (web requests got the new code instantly) but never signalled the
two supervisor `queue:work --max-time=3600` processes, so jobs kept running the *old* code for up to an
hour. Spec 038's whole point lives in job code (`ProcessPendingProduct`, `RescanProductFeatures` →
tenant on the usage row); the very next headsets rescan would have written untagged rows and looked
like the fix had not landed. Caught only because the worker PIDs and uptime were checked after deploy.

**Rule:** any deploy that touches `app/Jobs/` or a service jobs call needs `php artisan queue:restart`,
and the verification must include `supervisorctl status` showing fresh PIDs. Added as step 9b in
`.claude/commands/deploy.md`.

## 2026-09-21 — "The PostHog key is dead" was the wrong host, reported to the owner for four weeks

From 2026-08-24 to 2026-09-21 every SEO checkpoint tested `POSTHOG_PERSONAL_API_KEY` against
`us.posthog.com`, got HTTP 401, logged "credential dead" (F37) and handed the owner a recurring 5-minute
action. The key was fine. The project lives on **PostHog EU Cloud** — `config/services.php:85` and
`layouts/app.blade.php:52` both default to `https://eu.posthog.com`, and the same key returns 200 there.
It was caught only when the owner opened the PostHog settings page and the screenshot showed
`Region: EU Cloud`. Four checkpoints re-"verified" the failure by re-running the same wrong request.

**Rule:** a 401/403/404 from an external API is a claim about *one request*, not about the credential.
Before logging a credential as dead or assigning the owner an action: (1) read the host/region the app
itself uses for that service (`config/services.php`, the tenant `settings` rows) and test against *that*;
(2) if a service has regional hosts (PostHog us/eu, AWS, Google Cloud), try the other one. Re-running an
identical failing request is not re-verification.

**Same mistake, same day, second instance.** The session told the owner that
`.claude/commands/seo-status.md` was "guarded against self-edits" and listed the edit as his to-do. That
came from a 2026-06-19 todo note about a different file, copied forward into a spec and a handoff without
ever attempting the edit. When he asked why it was blocked, the edit succeeded on the first try. The rule
above covers inherited claims too: **a blocker read from an old note is a claim — try the action (when it
is safe and authorised) before assigning the work to someone else.**

## 2026-09-21 — A spec stated how an external API dimension behaves, from memory; the data said otherwise

Spec 040 told the builder to use GA4's `pagePathPlusQueryString` "because the existing rows come from
`landingPage`, which includes the query string". It does not — that is `landingPagePlusQueryString`. The
builder followed the spec faithfully. Shipped as written, outbound clicks on `/compare/x?preset=…` would
never have merged with the `/compare/x` landing row, and `?srsltid=` / `?fbclid=` tracking params would
have fragmented the counts — silently, with every test green, because the tests would have been written
to the same wrong spec. Caught only by the post-build verification query against prod:
`SELECT SUM(url LIKE '%?%') FROM seo_metrics WHERE source='ga4'` → 0 of 1,959.

The same pass found a second gap in the spec: seeding the new column with 0 and always listing it in the
upsert's update-columns meant a failed click fetch on a re-pulled date would overwrite a good stored
count with 0.

**Rule:** a claim in a spec about the *shape of existing data* ("rows include X", "URLs are stored as Y")
costs one SELECT to verify — run it **before** writing the spec, not after the build. This is the
2026-08-28 rule ("a rationale in a spec is a claim; verify it") applied to data shape. And for any new
column that joins an upsert: ask "what does this write on the failure path, on a row that already has a
value?"

## 2026-10-05 — A published "how we rank" sentence described weights the code does not have

The live semi-automatic guide's methodology note said "we weight espresso quality and steam wand performance most
heavily". `SelectLandingPagePicks` ranks overall picks with every feature at weight 50, plus the stored rating and a
price-tier credit (`ProductScoringService::scoreAllProducts`); only presets carry their own weights
(`feature_preset`). The sentence was written in session, read well, passed review, and was false. **Rule:** a
methodology sentence is a claim about code — read the scoring call before writing it, and quote only what the code does.

## 2026-10-05 — Errors from one store were filed as "expected" for six weeks

The 2026-10-04 picks run reported ~5 errors, all on Clive Coffee offers, and the session recorded them as "expected,
not a failure" (memory and summary). On 10-05 a category rescan errored on **all 36** Clive offers: Clive had
redesigned its site and both extension readers (listing and product page) matched nothing. No Clive offer had been
health-checked since 08-20 — including the semi-automatic guide's best-overall pick, which is sold only at Clive.
**Rule:** errors that cluster on one store are a broken reader until a saved page proves otherwise. Group rescan
errors by store after every run (`health_checked_at` per `store_id`), and never write "expected" without the check.

## 2026-10-05 — Deleted the good copy of a duplicate and kept a failed stub

Two "ECM Estetika" rows after a Clive scan: 4052 (older, holding the Clive link) and 5091 (created that morning).
The architect proposed deleting the new one as "the duplicate"; the owner approved; it ran. 4052 turned out to be
`status = failed`, brand NULL, never scored — not in the live pool at all — and 5091 was the only properly evaluated
copy. Caught an hour later when a Whole Latte Love import created a third copy and the matcher ignored 4052
(`AiService::matchProduct` only considers `status IS NULL` rows). **Rule:** before choosing which duplicate
survives, put `status`, `brand_id`, `is_ignored` and the feature-score count side by side. "Older" and "holds the
link" say nothing about which row is real.

## 2026-10-05 — Proposed an Amazon top-up for a category whose catalog lives at specialty stores

For c2d semi-automatic espresso the architect proposed three Amazon searches and argued "only Amazon listings can
earn" — while the store-mix query it had just run showed 69 of 166 offers on Amazon, and memory
`content-priority-high-ticket` (in the index, not opened) records that ~77% of c2d's estimated revenue comes from
Whole Latte Love clicks on $3–4k machines. The owner caught it. **Rule:** before proposing where to import from,
read the category's offers by store and import from where its catalog actually lives (the extension also reads
Whole Latte Love and Clive Coffee listing pages → `ingest-offer`). And open the memory whose index line touches the
decision before arguing from revenue.

## 2026-10-04 — Ask where a number comes from before optimising it; three wrong claims caught in one day

1. **The stars.** For months the SEO checks tracked CTR and position on product pages without asking where the
   gold stars came from. They were Amazon's rating in our `aggregateRating` — forbidden by Google's review-snippet
   guidelines — on half our impressions and most clicks. One URL-inspection call and one `searchAppearance` query
   answered it. **Rule:** when a rich result or metric matters to traffic, trace its source in the markup/data once.
2. **An identity normaliser that strips symbols.** Spec 041 said "lowercase, alphanumerics only" for model names;
   that makes `MV7+` equal `MV7`. The backfill `--dry-run` group report caught it before any write. **Rule:**
   identity keys keep the characters the domain uses as identity (`+`); and a dry-run that shows the groups to a
   human is worth keeping for every bulk identity change.
3. **`ORDER BY tenant_id … LIMIT 20` across tenants** returned only the first tenant's rows, and the SEO log briefly
   said pw2d had no preset-query rows. **Rule:** per-tenant questions get per-tenant queries (or a window function),
   never one capped query sorted by tenant.

## 2026-10-28 — Two wrong claims caught before they cost anything

1. **Two audit agents agreed on a defect the package already handles.** The review and performance reports both said a
   tenant setting takes up to 60 min to apply because nothing clears the resolver cache on save. stancl's base `Tenant`
   uses `InvalidatesResolverCache` (its `saved` hook clears every resolver), and the live switch had already shown the
   new title on the very next request. **Rule:** a finding about framework or package behaviour is checked in the
   vendor base class and against what prod has already shown. Two agents reading the same app code and agreeing is not
   independent confirmation (extends 2026-08-22).
2. **Same name is not same product.** Three "Shure BLX1288/CVL" listings went into the duplicates list; they are
   frequency bands (H9, H10, J11) sold for different regions. **Rule:** before calling same-name listings duplicates,
   read the listing titles for band, region, voltage or kit; merge only identical kits (lesson 2026-10-05 covers which
   copy to keep).

## 2026-11-27 — A uniqueness claim, sale-week drift, and Amazon's block on Claude's browser

1. **"Product slugs are unique" was half true.** The T4 spec said slugs are unique across all sites; on prod the index
   is `products_tenant_id_slug_unique` (unique per site), and two sites can share a slug. The audit caught it before
   deploy. **Rule:** a uniqueness or shape claim in a spec is one `SHOW INDEX` / `SELECT` on prod before it is written
   (extends "verify before you specify", 2026-09-21).
2. **10 of 13 pages STALE on Black Friday was the sale, not a change.** 22 of the 26 drifted picks had moved *down*
   more than 15%. **Rule:** before treating `price_drift` as a reason to sweep or rebuild, read each pick's direction;
   in a sale week (Black Friday → Cyber Monday, Prime Day) re-run the picks after the sale ends and act on what is
   still stale.
3. **Amazon shows Claude's built-in browser an "Access restricted … unauthorized AI agent" page.** **Rule:** Amazon
   listing checks go to the owner's browser or the extension run; never click through that page (extends 2026-10-24:
   the Claude-in-Chrome tab is not the extension's view either).
