# Archive — 2026-11-27 — finished items moved out of todo.md

Moved by `/summary` on 2026-11-27. Session record: `docs/summaries/2026-11-27-readers-click-non-pick-pages-weekly-run-widened.md`.

## Done this session (11-27)

- [x] **Wider weekly run (Spec 031 T4, owner OK 11-27)** — `scope=picks` now also covers comparison-page machines and
  every product page with a Google or store click in the last 28 days (cap 150). ~80 → ~150 offers. Readers' clicks
  land 99 : 6 on non-pick vs pick product pages.
  - Server only (new `BuildWeeklyRescanList` action), no extension change.
  - Audit 11-27: 0 critical, 1 high (a product URL with capital letters → the whole run returns 500; latent, 0 such
    rows on prod). All 5 fixes applied; 1,030 tests pass.
  - **DEPLOYED 11-27 (`2b45eb9`).** Live: c2d 99 offers (45 pick, 8 comparison, 46 clicked), pw2d 52 (35 pick,
    17 clicked).
  - The popup wording ("every pick on every guide") moved to the charset item.
  - → `docs/specs/031-content-maintenance-cadence.md` §2026-11-27
- [x] **Weekly picks runs 11-27** — c2d 98/99, pw2d 49/52, 0 condition flags. Audit: 10 of 13 STALE, almost all from
  Black Friday price drift (22 picks down vs 4 up). 4 unbuyable picks (still in todo).
- [x] **`/seo-status` 11-27** → SEO checkpoint UPDATE 2026-11-27.

## Done earlier, moved now

- [x] **Picks runs 11-07 / 11-08** — pw2d 34/35 (11-07), c2d 44/45 (11-08). Each run's one error was its first
  listing (Keychron K8 HE White 1249, KitchenAid Amazon 1428), and both read fine when opened by hand. Audit 11-08:
  8 of 13 STALE.
- [x] **Gemini back 11-08** — Google forced the billing account to prepay (zero balance → 402 since ~11-02).
  - Owner loaded ₪25, auto-reload off; TAU chatbox spend cap set to ₪0 (inactive). Prod test call 200.
  - The ₪781.18 shown is the tier's monthly ceiling, not a charge (pw2d's own spend ≈ $3/month).
- [x] **Duplicate product 5294 + offer 3833 deleted 11-08 (owner OK)** — Keychron K8 HE White scanned from the
  mechanical-keyboards category; the real one is 3022 / offer 1249 in ergonomic keyboards. Backup
  `/root/backups/dup-product5294-offer3833-before-delete-2026-11-08.sql`.
- [x] **Drawer change: funnel read 11-07, no readable effect, leave it off** — `BFrlzHNY` 14.1% → 5.8%, but only
  because c2d visitors doubled (product-page landers 13 → 48/wk) while store clickers stayed ~4/wk. 0 manual drawer
  opens since 10-19. → SEO checkpoint UPDATE 2026-11-07 "Drawer change"
- [x] **Bcyber blocked `eu.posthog.com` at home; owner turned it off in the Deco app 11-07** — local PostHog reads work
  again. coffee2decide's `posthog_host` stays `eu.posthog.com` (owner: no change). → SEO checkpoint UPDATE 2026-11-07
  "Estimated affiliate revenue"
