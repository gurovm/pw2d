# Session Summary — 2026-11-27 — Readers click product pages we never re-checked; the weekly run now covers them, and Black Friday drift is not a rebuild signal

**Commits:** `2b45eb9` (feat: Spec 031 T4, `BuildWeeklyRescanList`) · `5654bf1` (docs: bouncer gate notes left from 11-08) ·
`40aeee7` (docs: spec 031 T4 + three audit reports) · `835805d` (docs: SEO check + todo) · this summary
**Suite:** 1,030 passed, 0 failures (+10 new in `tests/Feature/RescanListControllerTest.php`), run before deploy
**Prod:** deployed `2b45eb9` on 11-27; every later commit is docs only, so prod matches the code on `origin/main`
**Prod writes:** none by Claude (no backups needed). The deploy had no migration. The owner's two picks runs refreshed
147 offers through the normal extension path (`POST /api/extension/ingest-offer`).
**Spec:** `docs/specs/031-content-maintenance-cadence.md` §2026-11-27 (T4) and §Audit fixes

> **The one-line lesson:** a weekly check of guide picks alone missed where readers go. 99 of 105 reader clicks on
> product pages (28 days, prod) landed on pages that are not picks, so the weekly run now covers them too.

## 1. What changed

- **Spec 031 T4: built, audited, deployed.** `GET /api/extension/rescan-list?scope=picks` now returns:
  - every guide pick;
  - the products on comparison (`/vs/`) pages;
  - every product whose page had a Google click or a store click in the last 28 days (cap 150).
  - Order: picks, then comparison, then clicked, oldest check first within each group; at most 500 rows.
  - The change is server-only (new `app/Actions/BuildWeeklyRescanList.php`). The extension is unchanged and fetches
    the list fresh on every run, so no reload was needed.
  - Live 11-27: c2d 99 offers (45 pick, 8 comparison, 46 clicked), pw2d 52 (35 pick, 17 clicked).
- **Audit: 0 critical, 1 high, all 5 fixes applied before deploy.** The high: a product URL with capital letters would
  have made the whole run return 500. It was latent (0 such rows on prod). Reports:
  - `docs/reviews/audit-2026-11-27-review.md`
  - `docs/security/audit-2026-11-27-security.md`
  - `docs/performance/audit-2026-11-27-performance.md`
- **Our own claim, corrected.** The spec said product slugs are unique across all sites. On prod they are unique per
  site (index `products_tenant_id_slug_unique`). The audit caught it; the spec and the cross-site test were fixed.
- **SEO check logged** → checkpoint UPDATE 2026-11-27 in `docs/summaries/2026-06-13-seo-status-checkpoint.md`.
- **Order for ~12-02 (owner OK 11-27):**
  1. Re-run both picks runs.
  2. Sweep any guide whose pick is still unbuyable.
  3. Then the high-ticket pages, then the rest.
  - Recorded in `docs/tasks/todo.md` and in memory `content-priority-high-ticket`.
- Committed the 11-08 trust-gate notes in `docs/ops/bouncer-session.md`, which that session had left uncommitted.

## 2. What was measured

All figures are from prod, read 11-27.

- **SEO (GSC through 11-24; detail in the checkpoint):**
  - pw2d's product pages with the score in the title: CTR 0.67% → 0.96%. c2d (old title) is flat. Only 18 clicks in
    two weeks, so the comparison runs one more check.
  - c2d bot impressions: 91% of query-attributed impressions, 10-30 → 11-24. The bots now repeat two fixed cold-brew
    queries.
  - Affiliate estimate: c2d ≈ $17/month, below the $50 trigger.
- **Where readers click (28 days, GSC clicks + GA4 store clicks on `/product/` pages):** 99 on non-pick pages vs 6 on
  pick pages. This is the measurement behind T4.
- **Picks runs (owner, extension):**
  - c2d: 98 of 99 updated, ~19.5 min.
  - pw2d: 49 of 52 updated, ~10 min.
  - 0 condition flags.
  - nginx shows 147 of 147 `ingest-offer` posts returned 200, so all 4 errors happened inside the browser, before
    anything was sent.
- **Page audit (`pw2d:landing-pages:audit`):**
  - 10 of 13 published pages STALE (8 of 13 on 11-08). FRESH: semi-automatic and both comparison pages.
  - Every stale page has price drift. Per pick, 22 moved down more than 15% from their snapshot and 4 moved up, so
    this is the Black Friday sale, not a lasting change.
- **4 unbuyable picks on 3 live guides:**
  - c2d manual grinders: Timemore C5 ESP Pro still has Amazon's "High price" label (since 11-08).
  - c2d gooseneck: Grosche Marrakesh is out of stock. Bonavita's 11-08 "High price" label has cleared.
  - pw2d mechanical keyboards: Keychron C3 Pro and Glorious GMMK 3 PRO HE are out of stock.
- 6 more products are out of stock or carry "High price", but they appear only on their own product pages (clicked
  set), not on any guide.
- **Not a build date:** `landing_pages.updated_at` reads 11-27 on every page because the audit writes freshness to the
  row.

## 3. What is still unknown

- **Why 4 Amazon listings errored:**
  - The listings: Clever Dripper 2462 (pour-over pick), Logitech G PRO X 3039 (headsets pick), NuPhy Air75 HE 3601
    (keyboards pick), Redragon 859 (clicked).
  - On pw2d this is not the old "first tab fails" pattern: the first post came 8 s after the list arrived.
  - Claude's browser can't check them: Amazon shows it an "Access restricted" page for AI agents. If they error again
    on 12-02, the owner opens them.
- **Whether the sale drift and the sell-outs clear after Cyber Monday (11-30).** The ~12-02 picks run answers it before
  any sweep.
- **Flagged clicked products don't name anything in the popup's result line.** By design, clicked rows carry no guide
  slug. The owner gets no prompt for them; today's 6 were found only through this session's query.
- The score-title comparison on c2d needs one more check (~12-04).
- Queue: 0 jobs, 0 failed jobs since midnight (11-27).
