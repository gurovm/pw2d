# Session Summary — 2026-12-03 — After Cyber Monday, 4 guides rebuilt; no live guide has an unbuyable pick

**Commits:** `3bf14ef` (approved drafts) · this summary commit · **Suite:** not run (no code touched)
**Prod:** runs `2b45eb9`; everything after it is docs — nothing to deploy
**Prod writes:** 4 `landing_pages` rows rewritten through a guarded script (ids 9, 1, 3, 8), each backed up first →
`/root/backups/2026-12-03-guides/` · `stale_reasons`/`freshness_checked_at` refreshed by the audit command
**Spec:** 031 (content maintenance cadence)

> **The one-line lesson:** after a sale, most price drift goes away but the *selection* doesn't wait: three of the new
> mechanical-keyboard picks dropped a whole price band since October, and the cheapest band's ranking credit put two of
> them at the top, so a guide rebuilt in December is built on December prices.

## 1. What changed

**Weekly picks runs (owner, extension, both sites), 1 day late:** pw2d 52/52, c2d 111 offers (78 Amazon, 26 Whole Latte
Love, 7 Clive), 0 errors. Popup said c2d "110 updated · flagged 1"; the flag is De'Longhi Magnifica Evo 3337's Amazon offer
1327, now read as a Renewed listing (correct; the product stays buyable via WLL 2216 at $499.95).

**Category sweeps (owner):** gooseneck 51/51 · mechanical keyboards 192/192 · semi-automatic 238 of 245 (run by mistake at
15:04 when super-automatic was meant; caught by checking which category's offers moved, not the owner's "done") ·
super-automatic 89/89 (popup said 88). All 0 errors.

**Prod writes (owner-approved drafts; four guards each: live row = before-snapshot, picks = fresh selection in order,
prices = snapshots, `ProseStyle` clean; audit FRESH after; live pages 200 with the new text and no old pick names):**

| Page (row) | Saved (UTC) | What changed | Backup · undo |
|---|---|---|---|
| c2d gooseneck (9) | 18:20 | 3 of 7: overall Cocinare Artisan → Cocinare 3735 $50; budget Grosche (out of stock) → Mecity $35; 7th → Cuisinart GK-1 $80 | `landing-gooseneck-before-rebuild.sql` · delete row 9, run the file |
| pw2d mechanical keyboards (1) | 18:20 | 5 of 7: GMMK 2 $55 overall, HyperX Alloy Origins 60 $50 budget, Keychron Q6 Max $240 hobbyist, Q5 Pro Wireless $220 streamer, SteelSeries Apex Pro TKL Wireless $130 7th | `landing-mech-keyboards-before-rebuild.sql` · delete row 1, run the file |
| c2d super-automatic (3) | 19:22 | budget Philips 4400 ("High price") → De'Longhi Magnifica Evo 4250 $550; 7th Philips 3300 → Magnifica Plus 3671 $500; Philips 4300 overall $580 → $400; edited lines elsewhere | `landing-super-auto-before-rebuild.sql` · delete row 3, run the file |
| c2d semi-automatic (8) | 19:22 | budget KitchenAid KES6503 → Breville Bambino 3287 $250; pool count 188 → 201 | `landing-semi-auto-before-budget-swap.sql` · delete row 8, run the file |

Same folder holds the drafts, live-before snapshots, the reusable script `save-guide.php <tenant> guide.json
live-before.json [--apply]` and `save-guides.log`. Drafts in the repo: `docs/drafts/2026-12-03-*` (`3bf14ef`).

## 2. What was measured (prod, 2026-12-03)

- **Audit after the picks runs:** still 11 of 13 STALE, but drifted picks fell from 26 (11-27) to 18 — 12 below the page,
  6 above (worst above: DJI Mic $85 → $160, Keychron Q5 Pro gray $120 → $200, Melitta 42oz +43%).
- **Unbuyable picks 4 → 3 after the picks run → 0 after the rebuilds.** Came back: Timemore C5 ESP Pro ($110), GMMK 3 PRO HE.
  Still out: Grosche Marrakesh, Keychron C3 Pro; new: Philips 4400 "High price".
- **December prices (measured against the 10-29 products backup):** GMMK 2 and HyperX Alloy Origins 60 were price tier 2 on
  10-29, now tier 1; SteelSeries Apex Pro TKL Wireless was tier 3, now tier 2. Tier 1 earns 100 vs 50 price credit in the
  default ranking (~7 points of match score), which is what puts the two cheap boards first.
- **Manual grinders:** selection unchanged, only WACACO Exagrind −19% → price patch, no sweep needed.
- **Cocinare 3735 vs Artisan 4325:** neither has a `model`; `ModelIdentity::match` returns the similarity fallback (86.8%), so
  they count as one kettle. The Artisan scores higher on all five but sits at $60, just above the cheap band.
- **Category health after the session:** HEALTHY gooseneck, super-automatic, mechanical keyboards; semi-automatic swept
  but held at "stale" by its 7 dead listings (oldest 08-20).

## 3. What is still unknown

- Whether the December prices revert, and when: Philips 4300 $400 (was $580; overall pick), Bambino $250 (exactly the top of
  the cheap band — a small rise flips the budget slot back to the KitchenAid), GMMK 2 $55, HyperX $50, SteelSeries $130.
  The weekly run will show it.
- Wired keyboards (GMMK 2, HyperX) have no wireless score and the scoring skips missing features, so they aren't marked down
  for it. The page says so; whether that's the right rule is an open design question, not a bug.
- Zulay Kitchen Magia 4186 ($100) in super-automatic reads like a pump machine → owner decision.
- Remaining STALE: manual grinders (price), pour-over, cold brew, Breville Express vs Pro (price), pw2d lavalier, podcast mics,
  ergonomic keyboards, headsets. Queue empty, no failed jobs today.
