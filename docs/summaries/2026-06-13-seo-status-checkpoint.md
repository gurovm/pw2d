# SEO Status Checkpoint — 2026-06-13

**Context:** First status check after Spec 022 reached prod (deployed 2026-06-07; the
2026-06-06 handoff had marked it shipped but prod was one commit behind — corrected this session).
This checkpoint exists so the **next check (~2026-06-20)** is a clean A/B against today's numbers.

## Verdict: the foundation is working

Every baseline metric improved vs the 2026-06-05 baseline, ahead of the 2–4 week expectation.

| Metric (28d GSC) | Baseline 2026-06-05 | **This check 2026-06-13** | Δ |
|---|---|---|---|
| Pages with impressions | 97 | **133** | +37% |
| Total impressions | 276 | **516** | +87% |
| Total clicks | 0 | **1** | first click ever |
| Avg position | 17.4 | **15.2** | +2.2 better |
| CTR | 0.00% | 0.19% | off zero |

**This row is the new number to beat on 2026-06-20.** One click is noise — the durable signal is
impression growth + position improvement. Tracks the "thesis is right" branch of the handoff decision tree.

## top_query insight (Spec 022 confirmed live)

`gsc_top_query` now populates correctly. The pattern in the data:

**Winners — preset compare pages matching high-intent NL queries:**
- "best mechanical keyboard for streamers" → `/compare/mechanical-gaming-keyboards?preset=streamer` — 27 impr, **pos 10.4**
- "best gaming headset for remote workers" → `/compare/gaming-chat-headsets?preset=remote-worker` — 25 impr, **pos 10.9**

This validates the "Compare with Intelligence" preset concept *as an SEO surface*. CTR is ~0 because
even the winners sit at ~pos 10 (page-1 bottom) — not yet click-earning. Pos 10 → ~5 is where clicks start.

**Isolated gap — same query class ranks badly for ONE category (productivity-ergonomic-keyboards):**
- "best ergonomic keyboards for programmers" → `?preset=programmer` — pos 57
- "best mechanical keyboard for rsi" → `?preset=rsi-sufferer` — pos 47.5
- "ergonomic keyboard for programmers" → pos 44

Parked as **F33** (spec only if the trend holds on 2026-06-20).

## Pipeline health

- GSC: HEALTHY (latest 2026-06-10, normal ~3-day lag; 213 rows/14d)
- GA4: reports **STALE** — but this is a **low-traffic false-positive**, not a failure (cron runs fine,
  GSC + top_query advancing, zero GA4 errors in log; GA4 only writes rows for URLs with sessions, so
  near-zero traffic days produce 0 rows and "latest date" lags). Tracked as **F34**.
- Cron hook present and firing. One transient `RedisException: Connection refused` at 2026-06-11 06:50
  (two log lines, self-recovered) — noted, no action.

## Decision this session

**Wait one more week** (chosen by owner). No on-page work until 2026-06-20 confirms the trend is durable.
If it holds, the data-driven first move is F33 (ergonomic preset content) + F31 (compare-page CWV weight),
both ranking levers aimed at pushing pos-10 / pos-44-57 pages up toward click-earning positions.

## Next-check (2026-06-20) opening moves

1. `php artisan pw2d:seo:status` on prod
2. Re-run the 28d aggregate query (see this session's history) — compare to the table above
3. Re-run the 14d top_query-by-impressions query — did the winners climb? did the ergonomic presets move?
4. If impressions/position still rising → green-light F33 + F31. If flat → reassess off-page (authority).

---

## UPDATE — 2026-06-19 check (trend CONFIRMED, acting)

| Metric (28d GSC) | 06-05 | 06-13 | **06-19** | Trajectory |
|---|---|---|---|---|
| Pages with impressions | 97 | 133 | **158** | ↑ |
| Total impressions | 276 | 516 | **928** | ↑↑ +80% wk/wk |
| Avg position | 17.4 | 15.2 | **13.7** | ↑ +1.5 |
| Clicks | 0 | 1 | 1 | flat |
| CTR | 0% | 0.19% | 0.11% | ↓ (impr grew, clicks flat) |

**Confirmed durable + accelerating.** Now firmly in the handoff's "impressions grow, CTR ~0%" branch.

**Crux:** "best mechanical keyboard for streamers" → `?preset=streamer` went 27→**133 impr (5×)** but
sits at **pos 10.4 with 0 clicks** — bottom of page 1, worst CTR real estate. The bottleneck is no longer
visibility; it's crossing **pos-10 → top-5**.

**Key architectural finding:** winning queries are preset-specific, but page *body content* is
category-level (meta is already preset-aware; content + FAQPage are not). → **Spec 023** (preset-aware
content depth) makes the body match the use-case query. **Spec 024** (F31 CWV) is the sequenced fast-follow.

**F33 (ergonomic gap) partially self-healed** — "best minimalist keyboard" pos 23→10.3; only rsi-sufferer
(pos 44) still lags. Subsumed by Spec 023.

**Decision (owner):** stop waiting, spec both (sequenced). Specs 023 + 024 drafted, awaiting approval to build.

### Next-check (~2026-07-03) — measure the bet
After 023 deploys, watch the streamer/remote-worker/minimalist queries: did position cross 10→top-5?
Did CTR move off 0%? That is the success criterion for the preset-content thesis.

---

## UPDATE — 2026-06-26 check (1 week post-023/025 deploy — TOO EARLY, pages holding not climbing)

| Metric (28d GSC) | 06-13 | 06-19 | **06-26** | Note |
|---|---|---|---|---|
| Pages with impressions | 133 | 158 | **191** | ↑ long tail expanding |
| Total impressions | 516 | 928 | **1,553** | ↑↑ +67% wk/wk |
| Clicks | 1 | 1 | **4** | quadrupled (still tiny) |
| Avg position | 15.2 | 13.7 | **17.1** | ⚠️ COMPOSITION ARTIFACT — 33 new pages entered at pos 34-44 and dragged the weighted avg; NOT a decline on target pages |
| CTR | 0.19% | 0.11% | **0.26%** | ↑ |

**Target preset queries (the thesis test) — HELD at ~pos 10, did NOT climb to top-5:**
- "best mechanical keyboard for streamers" `?preset=streamer`: 10.4 → 10.4 → **10.0** (129 impr, 0 clicks)
- "best gaming headset for remote workers" `?preset=remote-worker`: 11.0 → 10.8
- "best minimalist keyboard" `?preset=minimalist`: 10.3 → **10.0**

**Verdict: TOO EARLY.** Content ranking changes take 2-4 weeks to settle; 023 deployed 06-19 (1 week ago).
Real read is ~2026-07-03/10. Pages are holding on page-1-bottom; content alone hasn't broken the 10→5
plateau in a week. The plateau-at-exactly-10 across 3 distinct pages suggests the 10→5 jump needs the
OTHER levers (page experience / CWV / internal links / authority), not more content → **strengthens the
case to unhold Spec 024 (CWV)**.

### Next-check (~2026-07-03/10)
Same queries. If they cross 10→top-5 → 023 validated. If still stuck at 10 after 3-4 weeks → content is
not the lever for the climb; ship Spec 024 (CWV) and/or pursue internal-linking/authority. Either way,
impressions + indexation momentum (1,553 / 191 pages) remains strong and intact.

---

## UPDATE — 2026-06-27: Spec 024 (CWV) shipped; engagement read blocked; bottleneck decision

**Spec 024 deployed** (prod `170b405`): compare page renders 6 cards (was 12), schema decoupled so
ItemList stays 12; initial HTML 185KB→152KB (18%). PSI mobile: **Perf 81, LCP 3.1s, CLS 0.015, SEO 100**.
CLS 0.015 is excellent (skeleton footprint matched — no reveal shift). LCP barely moved (gated by
render-blocking + LCP image, not card count).

**Engagement check (PostHog, Jun 12-19 vs 19-26) = NOT READABLE.** Compare pages got 3→6 pageviews/week;
the handful of post-period engagement events (5 slider adjusts, 6 opens) are almost certainly the owner's
own QA, not real users. `preset_applied` instrumentation live but 0 events (low traffic). CONCLUSION:
on-site engagement can't be measured until clicks exist — the funnel is starved at the top (impressions
grow, but pos-10 → ~0 clicks → no compare visits). Engagement is GATED on the SEO climb.

**Bottleneck decision (owner, 2026-06-27): WAIT.** Do not chase LCP/CWV bottlenecks now (parked as F35).
Rationale: CWV is a tiebreaker; at pos-10 / low authority the real constraint is authority/off-page.
Let the Jul checkpoint decide. The full on-page push (023 content + 024 CWV + 025 UX) is now SHIPPED;
remaining levers if the climb stalls are off-page (authority/backlinks/landing pages), not more on-page code.

### THE decision point — next check (~2026-07-03/10)
1. Re-run the 3 target preset queries' positions (streamer / remote-worker / minimalist).
2. **Climb (10→top-5):** 023+024 worked → CWV/content validated; close F35; start measuring engagement (PostHog).
3. **Still stuck at 10:** on-page is not the lever → pivot to OFF-PAGE (authority/backlinks/landing pages);
   F35 (LCP pass) only if a focused page-experience push is wanted alongside, but authority is the bigger bet.

---

## UPDATE — 2026-07-03 check: AMBIGUOUS — small climb + impression collapse = mid-re-evaluation

**28d aggregate:** 209 pages / 1,849 impr / **6 clicks** / pos 16.4 / CTR 0.32%. Site-wide momentum intact
but decelerating (+19% wk vs +80% prior weeks). Pipeline fully HEALTHY (GA4 recovered on its own — F34 confirmed
as low-traffic artifact).

**Target queries — neither branch fired cleanly:**
| Query | Jun 19 | Jun 26 | **Jul 3 (14d)** |
|---|---|---|---|
| best mechanical keyboard for streamers | 10.4 | 10.0 | **9.1** — but impr 129→27 |
| best gaming headset for remote workers | 11.0 | 10.8 | **10.6** — impr 32→9 |
| best minimalist keyboard | 10.3 | 10.0 | fell out of top queries |

**Streamer page weekly trend (the tell):** wk23: 92 impr/pos 10.6 → wk24: 131/10.2 → **wk25: 20/12.4 →
wk26: 7/8.1**. Impressions collapsed ~90% right after the Jun 19 deploys (023 content + 025 reorder + 024
render change all hit the same day), while position on the REMAINING impressions went single-digit (8-9).

**Interpretation:** textbook post-change re-evaluation churn ("Google dance") — major page changes trigger
impression/ranking whiplash for 1-3 weeks. Position 8-9 on tiny volume is not a validated climb; impression
collapse right after a deploy is not a validated loss. TOO NOISY TO CALL.

**Secondary signal:** the 023 preset content opened NEW query surface for ergonomic/rsi (4+ query variants
now matching `?preset=rsi-sufferer` / `programmer`) — but at pos 37-47. Content creates the match; rank
still capped. Points the same direction as everything else: **authority is the emerging constraint.**

### Decision (2026-07-03)
- **Wait ~1 more week for the churn to settle** before final on-page verdict (re-check ~Jul 10-12).
- **Regardless of that verdict, begin off-page/authority planning NOW** — both branches of the fork point
  there, it's the long-lead-time work, and every remaining on-page lever is shipped. Off-page = backlinks,
  content marketing, possibly `/best-X-2026` landing pages (the one code-shaped piece).
- F35 (LCP pass) stays parked.

---

## UPDATE — 2026-07-10 check: VERDICT — STUCK. On-page is not the lever; pivot to off-page/authority.

**28d aggregate:** 222 pages / 2,040 impr / **7 clicks** / pos 16.2 / CTR 0.34%. Growth continues to
decelerate (+296 impr wk of Jun-26→Jul-3, +191 this wk). Pipeline: pw2d GSC + GA4 both HEALTHY.

**Trajectory table (extended):**
| Metric | 06-05 | 06-13 | 06-19 | 06-26 | 07-03 | **07-10** |
|---|---|---|---|---|---|---|
| Pages w/ impressions | 97 | 133 | 158 | 191 | 209 | **222** |
| Impressions | 276 | 516 | 928 | 1,553 | 1,849 | **2,040** |
| Clicks | 0 | 1 | 1 | 4 | 6 | **7** |
| Avg position* | 17.4 | 15.2 | 13.7 | 17.1 | 16.4 | **16.2** |

**Target pages, weekly (the verdict data):**
| Page | wk23 | wk24 | wk25 | wk26 | **wk27** |
|---|---|---|---|---|---|
| streamer (impr / wpos) | 92 / 10.6 | 131 / 10.2 | 20 / 12.4 | 14 / 9.0 | **7 / 10.7 (+first click!)** |
| remote-worker (headsets) | 37 / 10.7 | 26 / 10.8 | 1 / 11.0 | 0 | **0** |
| rsi-sufferer | 3 / 48.0 | 6 / 43.8 | 7 / 40.9 | 4 / 42.8 | **12 / 13.0** |

**Why this is now callable (3 weeks post-023/025, 2 post-024 — churn window over):**
1. Streamer never broke ~9 in 5 weeks of observation; impressions collapsed 131→7 and did NOT recover.
2. Remote-worker page lost impressions entirely (2 straight zero weeks) from a stable pos ~10.7 base.
3. rsi-sufferer — the counter-example that proves the rule: 023 content lifted it 48→13, and it is
   arriving at exactly the same ~10-13 band where the other two plateaued. Three independent pages,
   one ceiling. That is an authority cap, not a content gap.
4. All caveats acknowledged: weekly volumes are tiny (5-20 impr), single positions are noisy — but the
   direction (impression loss post-change, no recovery in 3 wks, shared ceiling) is consistent.

### Decision (2026-07-10)
- **VERDICT: pivot to OFF-PAGE/AUTHORITY.** Backlinks, content marketing, linkable assets;
  the one code-shaped play is `/best-X-2026` landing pages. Founder-led; Claude supports.
- **F35 (LCP pass): CLOSE as not-the-constraint** (pages didn't climb, but the blocker is authority —
  0.6s of LCP is not what caps pos 10 → pos 5 on a DA-nothing domain).
- **Optional parallel code track: Spec-027 — product-page content depth** (expand 2-sentence ai_summary
  into structured review; targets long-tail + the 128-page "Crawled – currently not indexed" rationing).
  Renumbered from "Spec-026 candidate" (026 = ItemList schema fix, shipped Jul 5).
- Engagement measurement stays blocked on click volume (7 total).

**coffee2decide (checked same day): PIPELINE BLOCKED — service account lacks permission on BOTH
GSC (`forbidden` on sc-domain:coffee2decide.com) and GA4 (PERMISSION_DENIED).** NO_DATA since connect.
The Jul-3 "smoke-tested OK" claim did not survive contact — either the grant was never saved on the
c2d property or it was made under a different property type. Owner action (5 min): GSC property →
Settings → Users → add `pw2d-seo-reader@pw2d-407419.iam.gserviceaccount.com` (Restricted is enough);
GA4 property → Access management → same address → Viewer. Then backfill:
`php artisan pw2d:seo:pull coffee2decide --gsc-window-days=10 --ga4-window-days=10`.
First readable c2d checkpoint stays ~Jul 25.

### C2D-1 RESOLVED (2026-07-12)
Owner granted GSC Restricted + GA4 account-level Viewer. GSC then worked immediately; GA4 still
PERMISSION_DENIED because the tenant's `ga4_property_id` was WRONG (`properties/15199060859` vs the
real property `properties/544169093` — read off the owner's Analytics admin URL). Fixed via tinker,
re-pulled. Both sources HEALTHY through 2026-07-10; zero days lost (GSC backfilled from Jul 3).
First c2d signal: 28 pages / 173 impressions / 0 clicks over Jul 3-10. Do NOT over-read; first real
checkpoint ~Jul 25.

---

## UPDATE — 2026-07-19 check: pw2d verdict unchanged (monitoring mode). coffee2decide FIRST READ — healthy ramp, entry positions 50-80, first click.

**Pipeline:** all 4 sources HEALTHY (both tenants).

### pw2d (monitoring only — Jul-10 authority verdict stands)
| Metric | 06-26 | 07-03 | 07-10 | **07-19** |
|---|---|---|---|---|
| Pages w/ impressions | 191 | 209 | 222 | **237** |
| Impressions | 1,553 | 1,849 | 2,040 | **2,175** |
| Clicks | 4 | 6 | 7 | **7** |

Deceleration continues (+135 impr/wk). Target queries: rsi-sufferer is now the largest preset surface
(28 impr "rsi keyboard") but drifted 13.0→14.4; streamer 10.7→11.6; everything oscillating in the same
10-15 band. **No reversal, no climb — the authority verdict stands. No new on-page specs.**

### coffee2decide — FIRST READ (data Jul 3–15)
Totals: 57 pages / 400 impr / **1 click** / wpos 57.7.
Weekly ramp: 16 → 205 → 179 (wk28 partial). Healthy crawl-in; at 2 weeks old it has MORE impressions
than pw2d had at its 06-05 baseline (276 over 28d).

**Query→page mapping is CORRECT out of the gate** (the intent architecture works):
| Surface | impr | entry pos |
|---|---|---|
| super-automatic espresso (8+ query variants) | ~170 | 54-65 |
| manual coffee grinders | ~51 | 77-83 |
| semi-automatic espresso | ~19 | 56-65 |
| product pages (Jura Z10, Melitta, Gaggia Velasca) | ~16 | **20-39** |

Notable: product pages enter at pos 20-39 — far better than compare pages (50-80). Long-tail product
queries are the soft entry point on a fresh domain (supports Spec-027-style product content depth later).

**Category-demand signal (for slow-coffee leaves #5-6):** super-automatic dominates demand by ~3x over
everything else; manual grinders solid #2. Early lean: the "Electric Burr Grinders" leaf (11 detached
seed products on hand) complements the espresso demand center. NOT final — re-read at ~Jul 25-Aug 1
with clicks/top_query maturing.

### Decisions (2026-07-19)
- pw2d: stay the course — off-page/authority is the active track (data studies, community, landing pages).
- coffee2decide: no action, let it crawl in. Next read ~Jul 25-Aug 1 doubles as leaf #5-6 selection.
- No new specs from this check.

---

## UPDATE — 2026-08-02 check: pw2d flat (as expected); coffee2decide CLIMBING HARD — weighted position 54→29 in four weeks, first 5 clicks.

**Pipeline:** all 4 sources HEALTHY. GSC data through Jul 30.

### pw2d (monitoring mode, authority verdict stands)
| Metric | 07-03 | 07-10 | 07-19 | **08-02** |
|---|---|---|---|---|
| Pages w/ impressions | 209 | 222 | 237 | **221** |
| Impressions (28d) | 1,849 | 2,040 | 2,175 | **2,199** |
| Clicks (28d) | 6 | 7 | 7 | **6** |

Fully plateaued — impressions flat, target presets oscillating pos 10-27 (rsi surface keeps widening:
"rsi keyboard" 44 impr / 12.4). Consistent with the Jul-10 verdict; the lever remains off-page.
No /best/ rows yet (pages published Aug 1; GSC lag).

### coffee2decide — the story this week
| wk | impr | clicks | wpos |
|---|---|---|---|
| 202626 | 16 | 0 | 54.1 |
| 202627 | 205 | 0 | 59.7 |
| 202628 | 354 | 1 | 50.4 |
| 202629 | 363 | 3 | **39.5** |
| 202630 (partial) | 255 | 1 | **28.9** |

28d: 167 pages / 1,177 impr / 5 clicks. **Weighted position improved ~25 points in 3 weeks while
impressions grew** — a genuine fresh-site climb, far steeper than pw2d's trajectory at the same age
(pw2d needed ~2 months to reach this impression level). First clicks arriving. The 023-content stack +
clean launch hygiene (slugs, sitemap, schema fixed pre-crawl) appear to be paying off on a domain with
no legacy baggage.

### Milestones this period
- 4 landing pages LIVE since Aug 1 (pw2d keyboards ×2, c2d super-auto + manual grinders — c2d pair
  published after the super-auto category sweep removed 4 semi-autos). Attribution marker: any /best/
  data + compare-page query shifts from wk31 onward trace to this launch.
- Spec 027 shipped (commit a35523f) incl. renewed/condition pipeline guards + sitewide tenant-color fix.
- Condition audits pending owner --ignore decision: pw2d 33, c2d 2.

### Decisions (2026-08-02)
- Next check ~Aug 9: first /best/ crawl read + remaining-categories batch decision (generate all,
  publish only credible pick tables).
- c2d leaf #5-6 selection: super-auto demand dominance persists; electric-burr-grinders lean holds.
  Decide at ~Aug 9 with another week of top_query data.
- pw2d: no on-page work; founder off-page track (data studies, outreach) is the active lever.

---

## UPDATE — 2026-08-09 check: /best/ pages crawled-in on BOTH tenants within 2–4 days, zero cannibalization. pw2d flat (verdict stands). c2d consolidating at wpos ~30, CTR 0.54%.

**Pipeline:** all 4 sources HEALTHY (GSC through Aug 6, normal lag).

### pw2d (monitoring mode — authority verdict stands)
| Metric | 07-10 | 07-19 | 08-02 | **08-09** |
|---|---|---|---|---|
| Pages w/ impressions | 222 | 237 | 221 | **239** |
| Impressions (28d) | 2,040 | 2,175 | 2,199 | **2,346** |
| Clicks (28d) | 7 | 7 | 6 | **3** |
| Weighted pos* | 16.2 | — | — | **18.4** |

*wpos worsening is the known composition artifact — new /best/ + widening rsi long-tail enter at pos 19–50.
Clicks 6→3 at these volumes is noise. Target presets: "rsi keyboard" still the widest surface (46 impr /
12.8), "streamer keyboards" 14 / 9.9 — same 10–15 band as the last 8 weeks. No reversal, no climb.

**First /best/ read (published Aug 1, GSC-submitted Aug 2):**
- Both pages impressing by Aug 3 (2–4 day crawl-in — the permanent-URL/sitemap plumbing works).
- `/best/productivity-ergonomic-keyboards`: 5 impr, pos 10–41, top query **"best productivity
  keyboards"** — a NET-NEW query neither preset page held. `/best/mechanical-gaming-keyboards`: 2 impr, pos ~26.
- **Cannibalization: NONE.** Every preset compare page kept its queries at unchanged positions; the /best/
  pages opened new "best X" head-query surface instead. Exactly the designed division of labor.

### coffee2decide — climb consolidating, clicks accumulating
28d: 197 pages / 1,468 impr / **8 clicks** / wpos 37.6 / **CTR 0.54%** (best CTR either tenant has posted).

| wk | impr | clicks | wpos |
|---|---|---|---|
| 202629 | 363 | 3 | 39.5 |
| 202630 | 385 | 1 | 29.8 |
| 202631 (4 of 7 days) | 366 | 3 | **31.8** |

Per-day impressions still growing (~55→~90/day); wpos consolidating around ~30 after the steep 54→29 run —
normal post-sprint digestion, not a stall.

- **`/best/super-automatic-espresso-machines`** crawling in at pos 70–98 on "best super automatic espresso
  machine" — the compare page holds the same query at ~61. Watch which URL Google settles on; /best/ is the
  intended winner. Manual-grinders /best/ page: no rows yet.
- **Product pages are the strongest surface:** 447 impr / wpos 21.5 / 3 clicks in 14d — long-tail model-number
  queries (ecam35075si, psa3228/41 @ pos 7.9, ep2330/10 @ 11.0, Snap cold brew @ 10.8). **Strongest evidence
  yet for Spec-028 (product content depth).**
- **Demand by surface (14d):** super-auto 132 · manual grinders 83 (+1 click) · semi-auto 44 · cold-brew 18
  (but its PRODUCTS pull big impressions: Snap 5-gal pos 10.8–12.6, OXO 64.9) · pour-over 18 · kettles 7
  (tiny volume but pos 9.3).

### Decisions (2026-08-09)
- **Remaining-categories batch: recommended GO.** The gate data is in: /best/ pages index fast, open net-new
  query surface, and cannibalize nothing. Generate all 7 remaining categories (pw2d mics/headsets/lavalier;
  c2d semi-auto/kettles/pour-over/cold-brew), publish only credible pick tables (<5 picks = command aborts).
  Owner reviews drafts in Filament before publish, per runbook.
- **c2d leaf #5–6: electric-burr-grinders lean CONFIRMED** — grinders are the #2 demand surface with a click,
  and 11 seed products are detached and waiting. Second slot still open (no new demand signal for a specific
  6th leaf; cold-brew/pour-over already exist as leaves).
- **Spec-028 (product content depth) case keeps strengthening** — gated behind the evaluateProduct grounding
  guardrail + ~32 polluted ai_summaries cleanup.
- pw2d: authority verdict unchanged; founder off-page track remains the lever.

---

## UPDATE — 2026-08-17 check: coffee2decide BREAKOUT (best week on every axis). pw2d clicks 3→10 but **product pages, not preset pages** — authority verdict stands. Cannibalization watch CLEARED.

**Pipeline:** all 4 sources HEALTHY. GSC through 2026-08-14 (normal 3-day lag), GA4 through 08-16.
Week 202632 is **6 of 7 days** — per-day rates below are adjusted where it matters.

### The headline finding: product pages are the click engine on BOTH tenants

28d by surface:

| Tenant | Surface | Pages | Impr | Clicks | wpos | CTR |
|---|---|---|---|---|---|---|
| c2d | **product** | 194 | **1,289** | **10** | **18.8** | 0.78% |
| c2d | compare | 24 | 770 | 5 | 45.1 | 0.65% |
| c2d | best | 1 | 51 | 0 | 59.2 | 0% |
| pw2d | **product** | 232 | **1,790** | **8** | **17.8** | 0.45% |
| pw2d | compare | 15 | 564 | 1 | 22.9 | 0.18% |
| pw2d | best | 2 | 31 | 1 | 38.4 | 3.23% |

**Product pages = 68% of impressions, 72% of clicks, and the best weighted position on both tenants.**
Third consecutive checkpoint where this strengthens; it is no longer a hint. Every pw2d product click
came from a model-number query at pos 4.7–8.8 (`aoc gk330` ×4 clicks, `ymdk sofle`, `ymdk corne4x6`,
`mistel md600`). Same on c2d (`kingrinder k7 review`, `mhw-3bomber r3 pro review`, coletti crag ×3).

### coffee2decide — breakout week
| Metric | 07-19 | 08-02 | 08-09 | **08-17** |
|---|---|---|---|---|
| Pages w/ impressions | — | 197 | 197 | **221** |
| Impressions (28d) | — | 1,468 | 1,468 | **2,112** |
| Clicks (28d) | 1 | 5 | 8 | **15** |
| Weighted pos | 54 | 37.6 | 37.6 | **29.3** |
| CTR | — | 0.34% | 0.54% | **0.71%** |

| wk | impr | clicks | wpos | days |
|---|---|---|---|---|
| 202630 | 385 | 1 | 29.8 | 7 |
| 202631 | 564 | 5 | 30.7 | 7 |
| 202632 | **839** | **6** | **23.7** | 6 |

~140 impr/day vs ~80 the week before, and wpos broke below 25 for the first time. Best week on
impressions, clicks, and position simultaneously. Not a composition artifact — the compare and
product surfaces both improved.

### pw2d — clicks moved, but not on the target pages
| Metric | 07-19 | 08-02 | 08-09 | **08-17** |
|---|---|---|---|---|
| Pages w/ impressions | 237 | 221 | 239 | **251** |
| Impressions (28d) | 2,175 | 2,199 | 2,346 | **2,402** |
| Clicks (28d) | 7 | 6 | 3 | **10** |
| Weighted pos | — | — | 18.4 | **19.2** |

**Target preset queries — unchanged for a ninth week.** Zero clicks across all of them.

| Query | Path | Impr | Pos (08-17) | Pos (prior) |
|---|---|---|---|---|
| rsi keyboard | ergonomic?preset=rsi-sufferer | 15 | 12.5 | 12.8 |
| streamer keyboards | gaming?preset=streamer | 8 | 11.3 | 9.9 |
| best ergonomic keyboard for programmers | ergonomic?preset=programmer | 8 | 14.8 | — |
| pro gaming keyboards | gaming?preset=pro-gamer | 8 | 35.6 | — |
| best mechanical keyboard for rsi | ergonomic?preset=rsi-sufferer | 5 | 15.7 | — |

Still the same 10–15 band held since June. **The Jul-10 authority verdict stands for compare pages** —
the 3→10 click recovery is entirely product + /best/, not the presets.

**First /best/ click on pw2d:** `/best/mechanical-gaming-keyboards`, query **"best keyboards for gaming"**
@ pos 11.0 (2026-08-12). The /best/ surface also holds "best gaming keyboards" @ 9.0 and "best mechanical
keyboards 2026" @ 16.7 — head queries no preset page ever reached. 3.23% CTR on tiny volume, but the
designed division of labor is producing.

### Cannibalization watch (opened 2026-08-09) — **CLEARED, no action**
`/compare/super-automatic-espresso-machines` weekly, six weeks:

| wk | impr | wpos |
|---|---|---|
| 202627 | 100 | 63.1 |
| 202629 | 96 | 53.5 |
| 202631 | 87 | 50.8 |
| 202632 | 92 | **48.3** |

The compare page held its volume and its position *improved* 63→48 across the whole /best/ launch
window, while `/best/super-automatic-espresso-machines` added 51 impressions of separate surface
(pos 39–77). Both URLs coexist on the query cluster with no measurable transfer. Watch closed.

### The 8 newer /best/ pages have zero GSC rows — too early, but manual-grinders is on notice
Only the 3 original pages (published Aug 1) have ever impressed. Sitemaps verified correct — all 11
`/best/` URLs present on both domains. The 8 published after the Aug-9 GO have had ~3–5 eligible days
against a 3-day lag, so **not yet a finding**. Exception worth tracking: `/best/manual-coffee-grinders`
has been live since ~Aug 1 with **zero rows in 13+ days**, on c2d's #2 demand surface. Re-check Aug 23;
if still empty while its siblings index, that's a page-level indexing problem, not crawl latency.

### Compare-page cleanup impact — unreadable this week (baseline recorded)
The unbuyable-product filter shipped ~Aug 12–16; GSC ends Aug 14. pw2d weekly impressions for the
affected categories, for next week's diff:

| wk | headsets | mics | lavalier |
|---|---|---|---|
| 202629 | 12 | 111 | 16 |
| 202630 | 9 | 123 | 6 |
| 202631 | 7 | 80 | 6 |
| 202632 (6d) | 5 | 79 | 4 |

Headsets and lavalier were already drifting down *before* the cleanup, so attribution will be muddy.
Judge on 202633–202634.

### Decisions (2026-08-17)
- **Spec-028 (product content depth) is now the highest-leverage unbuilt work.** Three checkpoints of
  converging evidence: product pages own the impressions, the clicks, and the best positions on both
  tenants, and every click is a model-number query landing at pos 4–9. Unblock it — the gate is the
  `evaluateProduct` grounding guardrail + the ~32 polluted `ai_summaries`. Recommend specifying it next.
- **Orphaned `/product/{slug}` decision is now urgent, and the data says NOINDEX not exclude.** Product
  pages are the top click surface, so an orphaned page with no CTA converts a hard-won click into a dead
  end. `noindex` while unbuyable (auto-clearing on a clean rescan) preserves the surface for products
  that come back; sitemap exclusion alone leaves the page indexed and clickable. **Owner call still.**
- **pw2d compare pages: authority verdict unchanged.** No new on-page specs for presets. Founder off-page
  track remains the lever.
- **c2d: no intervention.** It is compounding on its own; do not perturb it mid-climb.
- Cannibalization watch closed.

### Next check (~2026-08-23/24)
1. Did the 8 new `/best/` pages index? Specifically `/best/manual-coffee-grinders`.
2. Compare-page cleanup effect on headsets/mics (weeks 202633–34 vs the baseline above).
3. c2d — does 202633 hold ~140 impr/day, or was 202632 a spike?
4. First PostHog engagement read is now viable on c2d (15 clicks in 28d clears the floor).

---

## UPDATE — 2026-08-24 check: c2d preset-compare pages START EARNING CLICKS — the surface pw2d's authority verdict left for dead. pw2d slipped on every axis. **Positive confirmation of the authority thesis.**

**Pipeline:** 4/4 HEALTHY. GSC through 2026-08-21 (normal 3-day lag), GA4 through 08-23.
Week 202633 is **6 of 7 days** on both tenants — per-day rates used where it matters.

### The headline: the preset architecture works. It just needs a domain that ranks.

The Jul-10 verdict ("on-page is not the lever; pivot to authority") was inferred from a *negative* —
pw2d presets plateaued at pos 10-15 and never converted. This week supplies the **positive** control.
c2d's preset-compare pages sit at pos 6-22 and **earn clicks**:

| Surface | impr | clicks | pos |
|---|---|---|---|
| `/compare/manual-coffee-grinders?preset=beginner` | 6 | **2** | 13.7 |
| `/compare/gooseneck-kettles?preset=tea-drinker` | 2 | **1** | 6.5 |
| `/compare/manual-coffee-grinders?preset=traveler` | 2 | **1** | 13.5 |
| `/compare/pour-over-drippers-brewers` | 2 | **1** | 3.0 |
| `/compare/manual-coffee-grinders` ("compare coffee grinder online 193") | 6 | **1** | 16.8 |

**6 of c2d's 21 clicks came from the compare surface** (CTR 0.79%) versus **1 click on pw2d's entire
compare surface across 495 impressions** (CTR 0.20%). Same code, same preset design, same schema —
opposite outcomes, separated by rank. Specs 023/024/025 were not wasted; they were shipped onto a
domain that could not rank them. **Do not re-open on-page work for pw2d presets on the strength of
this** — the read is that the on-page work is already correct and waiting on authority.

### pw2d — down on every axis
| Metric | 07-10 | 07-19 | 08-02 | 08-09 | 08-17 | **08-24** |
|---|---|---|---|---|---|---|
| Pages w/ impressions | 222 | 237 | 221 | 239 | 251 | **271** |
| Impressions (28d) | 2,040 | 2,175 | 2,199 | 2,346 | 2,402 | **2,367** |
| Clicks (28d) | 7 | 7 | 6 | 3 | 10 | **12** |
| Weighted pos | 16.2 | — | — | 18.4 | 19.2 | **20.2** |
| CTR | 0.34% | — | — | — | — | **0.51%** |

Weekly per-day impressions: 202632 **101/day** → 202633 **73/day** (−28%). First genuine per-day
decline since the series began; page count still rising, so this is thinning per-page demand, not
de-indexation. Clicks 10→12, still essentially all product pages (`aoc gk330` 188 impr / 4 clicks
@ pos 7.5 is 8% of the tenant's impressions by itself).

**Target preset queries — degraded, tenth consecutive week with zero clicks:**
| Query | 08-09 | 08-17 | **08-24** |
|---|---|---|---|
| rsi keyboard | 12.8 | 12.5 | **17.4** |
| streamer keyboards | 9.9 | 11.3 | **14.8** |
| best ergonomic keyboard for programmers | — | 14.8 | **18.6** |
| pro gaming keyboards | — | 35.6 | **35.6** |

Every tracked query moved *down* 2-5 positions. The 10-15 band held since June has become a 15-21
band. Consistent with authority erosion relative to competitors, not with a page-level regression.

### c2d — 202632 was NOT a spike; the climb is holding
| Metric | 08-02 | 08-09 | 08-17 | **08-24** |
|---|---|---|---|---|
| Pages w/ impressions | 197 | 197 | 221 | **229** |
| Impressions (28d) | 1,468 | 1,468 | 2,112 | **2,715** |
| Clicks (28d) | 5 | 8 | 15 | **21** |
| Weighted pos | 37.6 | 37.6 | 29.3 | **26.6** |
| CTR | 0.34% | 0.54% | 0.71% | **0.77%** |

| wk | impr | clicks | wpos | days | per-day |
|---|---|---|---|---|---|
| 202631 | 564 | 5 | 30.7 | 7 | 81 |
| 202632 | 994 | 7 | 24.2 | 7 | **142** |
| 202633 | 807 | 8 | 25.1 | 6 | **135** |

**Answer to last check's Q3: HOLDING.** 135/day vs 142/day is flat, not a retreat. Clicks rose 7→8
on a shorter week. wpos steady at ~25. Product pages remain the engine (1,736 impr / 14 clicks /
wpos 17.7), but compare is now genuinely contributing.

### Q1 — the 8 `/best/` pages: STILL ZERO ROWS. Cause narrowed; it is not a page-level block.
Only **3 of 11** `/best/` pages have ever recorded a GSC row:

| Tenant | Page | created | first row | impr | clicks | wpos |
|---|---|---|---|---|---|---|
| c2d | super-automatic-espresso-machines | 08-01 | 08-02 | 91 | 0 | 53.1 |
| pw2d | mechanical-gaming-keyboards | 08-01 | 08-03 | 24 | 1 | 44.8 |
| pw2d | productivity-ergonomic-keyboards | 08-01 | 08-03 | 19 | 0 | 33.3 |

`/best/manual-coffee-grinders` is now at **23 days with zero rows** — it was put "on notice" on 08-17
and has failed the re-check. The other 7 (created 08-09) are at 15 days.

**Ruled out this session:** HTTP 200 on all sampled pages; all 11 present in both sitemaps; canonical
is self-referential and correct; no `noindex` meta; robots.txt clean. So this is **not** a page-level
block — it is crawl/indexation rationing, the same constraint behind pw2d's 128 "Crawled – currently
not indexed" pages.

**New structural finding — the `/best/` pages are near-orphaned.** Verified by fetching rendered HTML:
neither homepage links to any `/best/` URL, on either tenant. The only internal link found was
`/compare/manual-coffee-grinders` → `/best/manual-coffee-grinders` — i.e. **one inbound internal link
per page, from its own sibling compare page**, which itself sits at wpos 45. This does not by itself
explain why super-auto indexed and manual-grinders did not (both are linked the same way), so it is
not proven as *the* cause — but a one-link, no-homepage-path page is the weakest possible crawl
signal, and it is the only lever here that is code-shaped rather than authority-shaped. Filed as F36.

### Q2 — cleanup impact on headsets/mics: UNREADABLE, and the 08-17 baseline was wrong
The baseline table recorded on 08-17 **does not reproduce**. Actual GSC impressions today:

| wk | headsets (recorded → actual) | mics (recorded → actual) | lavalier (recorded → actual) |
|---|---|---|---|
| 202629 | 12 → 9 | **111 → 4** | 16 → 16 |
| 202630 | 9 → 7 | **123 → 3** | 6 → 6 |
| 202631 | 7 → 6 | **80 → 2** | 6 → 6 |
| 202632 | 5 → 3 | **79 → 2** | 4 → 4 |

Lavalier matches exactly and headsets is within GSC's normal historical revision, but **mics is wrong
by ~25×**. Most likely cause: the 08-17 query matched `%mic%`, which catches every *microphone product
page* slug, not the `podcast-studio-mics` compare page. **The planned cleanup diff cannot be run against
that row.** What is readable: all three compare pages are 2-3 impressions/week and were declining
*before* the Aug 12-16 cleanup. At this volume no attribution is possible now or later — **close the
cleanup-impact watch as unmeasurable** rather than carrying it forward.

### Q4 — PostHog engagement read: BLOCKED on a dead credential
c2d's 21 clicks clear the volume floor, so the read was attempted. `POSTHOG_PERSONAL_API_KEY` in the
local `.env` is well-formed (`phx_` prefix, 52 chars) but PostHog returns `authentication_failed` on
both `us.posthog.com` and `app.posthog.com`. The key has been revoked or expired. **Owner action:
mint a new personal API key** (PostHog → Settings → Personal API keys) and update local `.env`.
Engagement remains unmeasured — now for a credential reason, not a traffic reason. Filed as F37.

### Unplanned finding — all 5 pw2d landing pages are STALE (`selection_drift`), all 6 c2d pages FRESH
`pw2d:landing-pages:audit` at 2026-08-24 13:02 flags every pw2d page and no c2d page. pw2d pages were
last generated 08-14/16; c2d's were regenerated 08-21.

**Verified genuine drift, NOT the H-A phantom-drift failure mode.** Audit finding H-A predicts that a
`modelKey()` false-merge can drop a pool below `MIN_PICKS`, make `execute()` throw, and leave a page
stamped `selection_drift` forever with nothing actually wrong. Checked directly against prod for
`mechanical-gaming-keyboards`: `SelectLandingPagePicks::execute()` returns **7 picks without throwing**,
and 2 of the 7 stored picks genuinely differ (slots 5 and 6: `2742→2799`, `2691→2722`). So the pages
are really 10 days out of date. H-A remains open and unrelated to this.

**Do not regenerate these pages yet.** Per the standing response rule, a drift signal detects but does
not authorise a rebuild, and pw2d's pool is unverified — weekly pick verification has *never* been run
for this tenant. Correct order is verify → sweep → rescan → regenerate.

### Decisions (2026-08-24)
- **pw2d authority verdict: UNCHANGED, and now positively confirmed** by the c2d control. No new
  on-page specs for pw2d presets. Off-page/authority remains the only lever.
- **c2d: no intervention.** Compounding on its own; do not perturb mid-climb.
- **Cleanup-impact watch: CLOSED as unmeasurable** (2-3 impr/week surfaces).
- **`/best/` internal linking → F36**, the one code-shaped play available. Recommend a spec.
- **PostHog key → F37**, owner action, 5 minutes.
- **pw2d landing-page drift feeds the existing Tier-3 top-up run sheet** — verify picks first.

### Next check (~2026-08-31)
1. Did the pw2d per-day decline (101→73) continue, or was 202633 a short-week artifact?
2. Do c2d compare-page clicks repeat, or were the 6 a one-week cluster? This is the load-bearing signal.
3. Any GSC row at all on the 8 silent `/best/` pages — especially if F36 linking ships.
4. PostHog engagement read on c2d, if the key is replaced.

---

## UPDATE — 2026-09-01 check: c2d compare clicks REPEAT (Q2 answered YES) and `/best/` pages break through on both tenants (Q3). pw2d's slide is REAL, not a composition artifact — first same-page-cohort proof.

**Pipeline:** 4/4 HEALTHY. GSC through 2026-08-29 (normal 3-day lag), GA4 through 08-30/31. Week 202634
is a full 7 days on both tenants, and GSC backfilled c2d 202633 to 7 days (807→948 impr) — last check's
"6 of 7 days" caveat is now closed.

### pw2d — the decline is genuine; the composition-artifact defence no longer holds
| Metric | 07-10 | 08-02 | 08-09 | 08-17 | 08-24 | **09-01** |
|---|---|---|---|---|---|---|
| Pages w/ impressions | 222 | 221 | 239 | 251 | 271 | **314** |
| Impressions (28d) | 2,040 | 2,199 | 2,346 | 2,402 | 2,367 | **2,187** |
| Clicks (28d) | 7 | 6 | 3 | 10 | 12 | **14** |
| Weighted pos | 16.2 | — | 18.4 | 19.2 | 20.2 | **23.1** |
| CTR | 0.34% | — | — | — | 0.51% | **0.64%** |

Weekly: 202631 614 · 202632 709 · 202633 502 · 202634 **577** (82/day). So last check's Q1 — was the
101→73/day drop a short-week artifact? — resolves as **partly**: 202633 was a genuine trough, 202634
recovered to 82/day, still below the 101/day of 202632. Impressions are roughly flat-to-down; position
is the axis that moved.

**The finding that matters: this is not new pages dragging the average.** Restricting the series to the
*stable cohort* (pages that already had GSC rows before the 28-day window — no new entrants at all):

| wk | impr (stable cohort) | wpos (stable cohort) |
|---|---|---|
| 202630 | 497 | 20.5 |
| 202631 | 571 | **18.5** |
| 202632 | 658 | 19.9 |
| 202633 | 428 | 23.6 |
| 202634 | 434 | **27.6** |

The same pages that ranked at 18.5 four weeks ago rank at 27.6 today. Every prior checkpoint could
attribute pw2d's weighted-position drift to long-tail entrants; that explanation is now ruled out.
The all-pages series (18.3 → 20.2 → 23.4 → 29.9) and the stable-cohort series move together.

**It is broad, not one page.** Per-page 202631 → 202634 impressions: the tenant's biggest single page
`/product/aoc-gk330-eeydn` is *stable* (63 → 60 impr, pos 7.3 → 6.8), while a tail of product pages
collapsed (`aula-hero-68` 16 → 1, `skyloong-gk104-pro` 15 → 1, `redragon-k668` 15 → 11 with pos 16.7 →
26.5). Nothing here looks like a page-level regression; it looks like tail demand being reallocated away
from a domain that does not rank.

**Target preset queries — one click, the first on this surface in ~11 weeks:**
| Query | 08-17 | 08-24 | **09-01** |
|---|---|---|---|
| rsi keyboard | 12.5 | 17.4 | **15.7** |
| streamer keyboards | 11.3 | 14.8 | **18.7** |
| best ergonomic keyboard for programmers | 14.8 | 18.6 | **55.9** |
| best mechanical keyboard for gaming | — | — | **22.5** |
| `"g515 lightspeed tkl" "battery life" "lighting off"` | — | — | **10.3 → 1 CLICK** |

The click is on `/compare/mechanical-gaming-keyboards?preset=wireless` (3 impr / 1 click / pos 10.3).
**Do not over-read it** — it is a quoted, operator-style query from a user who already knew the model
and the exact spec they wanted. It is a validation that the preset surface *can* convert at pos ~10, not
evidence that the surface has started working. pw2d's whole compare surface: 143 impr / 1 click over 14
days, versus c2d's 599 impr / 6 clicks.

`best ergonomic keyboard for programmers` at 18.6 → 55.9 is the single worst move. The page behind it
(`/compare/productivity-ergonomic-keyboards`) has slid for three straight weeks: wpos 18.3 (202631) →
22.3 → 33.5 → **38.3**, impressions 65 → 76 → 40 → 34. That page is also one of the three carrying
`selection_drift` + `price_drift` and was last regenerated 08-14/16. Correlation only — the same slide
appears on pages that were never stale — but it is the next category on the top-up run sheet anyway,
so the rebuild will double as the test.

### c2d — Q2 ANSWERED: compare clicks repeat. The climb is now nine weeks old.
| Metric | 08-02 | 08-09 | 08-17 | 08-24 | **09-01** |
|---|---|---|---|---|---|
| Pages w/ impressions | 197 | 197 | 221 | 229 | **253** |
| Impressions (28d) | 1,468 | 1,468 | 2,112 | 2,715 | **3,367** |
| Clicks (28d) | 5 | 8 | 15 | 21 | **28** |
| Weighted pos | 37.6 | 37.6 | 29.3 | 26.6 | **26.3** |
| CTR | 0.34% | 0.54% | 0.71% | 0.77% | **0.83%** |

| wk | impr | clicks | wpos | per-day |
|---|---|---|---|---|
| 202631 | 564 | 5 | 30.7 | 81 |
| 202632 | 994 | 7 | 24.2 | 142 |
| 202633 | 948 | 8 | 25.9 | 135 |
| 202634 | **988** | **9** | 27.2 | **141** |

Three consecutive weeks at 135–142 impressions/day with clicks stepping 7 → 8 → 9. Position has stopped
improving (24.2 → 27.2) while volume holds, which is what consolidation looks like after a climb.

**Q2 — do compare clicks repeat? YES.** 14-day surface split:

| Tenant | surface | impr | clicks | wpos |
|---|---|---|---|---|
| c2d | product | 1,023 | 7 | 18.1 |
| c2d | **compare** | **599** | **6** | 42.3 |
| c2d | best | 24 | 1 | 23.3 |
| pw2d | product | 742 | 4 | 25.5 |
| pw2d | **compare** | **143** | **1** | 41.3 |
| pw2d | best | 24 | 0 | 20.7 |

Six compare clicks again, in a fresh 14-day window — the 08-24 cluster was not a one-week event. Top
converter this period: `/compare/semi-automatic-manual-espresso-machines?preset=beginner-hobbyist`
("semi-automatic espresso for beginners", 7 impr / 1 click / pos 8.6). The authority thesis holds its
positive control: identical code, opposite outcome, separated only by rank.

### Q3 — the silent `/best/` pages: BREAKTHROUGH. 3 of 11 → 6 of 11, without F36 shipping.
| Tenant | Page | first row | last row | impr | clicks | wpos |
|---|---|---|---|---|---|---|
| c2d | super-automatic-espresso-machines | 08-02 | 08-27 | 99 | **1** | 50.6 |
| c2d | **gooseneck-kettles** | **08-26** | 08-29 | 6 | 0 | **4.8** |
| pw2d | mechanical-gaming-keyboards | 08-03 | 08-29 | 33 | **1** | 38.7 |
| pw2d | productivity-ergonomic-keyboards | 08-03 | 08-29 | 28 | 0 | 28.1 |
| pw2d | **lavalier-wireless-systems** | **08-24** | 08-24 | 1 | 0 | **8.0** |
| pw2d | **podcast-studio-mics** | **08-29** | 08-29 | 1 | 0 | **6.0** |

Three new pages crossed into GSC since the last check, and c2d's super-auto page earned the format's
first click. Two observations:

1. **The new entrants did NOT enter at pos 30–50.** Gooseneck kettles 4.8, podcast mics 6.0, lavalier
   8.0. Tiny volume, but these are top-of-page-one positions on whatever narrow query matched. The
   `/best/` format is not being suppressed; it was waiting to be crawled.
2. **F36 (internal linking) never shipped, and the pages indexed anyway.** The near-orphan finding from
   08-24 stands as a description, but it is now falsified as *the* blocker. F36 drops from "the one
   code-shaped play available" to a cheap, optional accelerant. **Recommendation: do not spec it now.**

`/best/manual-coffee-grinders` is now at **31 days with zero rows** and is the sole remaining outlier —
its 7 siblings created 08-09 are at 23 days with 2 of 7 through. No action; note it and move on.

### Q4 — PostHog: STILL BLOCKED, unchanged
`POSTHOG_PERSONAL_API_KEY` in local `.env` is the same 52-char `phx_` key and still returns HTTP 401 on
`us.posthog.com`. F37 remains an owner action (5 minutes: PostHog → Settings → Personal API keys).
c2d's 28 clicks are well over the volume floor, so this is the only thing standing between us and the
first engagement read.

### Decisions (2026-09-01)
- **pw2d authority verdict: UNCHANGED, and now proven on the stable cohort.** Same pages, 18.5 → 27.6 in
  four weeks. No new on-page specs for pw2d. This is the strongest evidence yet that the constraint is
  off-page.
- **The one pw2d preset click is not a signal reversal.** Logged, not acted on.
- **F36 (`/best/` internal linking): DOWNGRADED, do not spec.** Pages are indexing without it.
- **Cleanup-impact watch stays closed** (2–3 impr/week surfaces, unmeasurable).
- **c2d: still no intervention.** Nine weeks of compounding; do not perturb.
- **Ergonomic-keyboards compare page** is sliding *and* stale *and* next on the top-up sheet — the
  rebuild proceeds on the run sheet's schedule, not as an SEO intervention.

### Next check (~2026-09-07/08)
1. Does the pw2d stable-cohort wpos keep falling past 27.6, or stabilise? Two more weeks of decline
   would justify re-examining whether anything site-wide changed (crawl budget, sitemap, internal links).
2. Do c2d compare clicks hold a third consecutive period at ~6?
3. Do the three new `/best/` entrants accumulate rows, and does `/best/manual-coffee-grinders` ever appear?
4. PostHog engagement read on c2d — if the key is finally replaced.
5. Does the ergonomic-keyboards rebuild (Tier-3 top-up) show up on that page's slide?

---

## UPDATE — 2026-09-21 check: the 09-01 pw2d alarm is CANCELLED. Page-one impressions more than doubled on BOTH tenants in the same three weeks — a common (Google-side) cause, not our work. Clicks have not followed.

*(The 09-07/08 and 09-14 checks were skipped; this read covers three weeks.)*

**Pipeline:** 4/4 HEALTHY. GSC through 09-17 (pw2d) / 09-18 (c2d), GA4 through 09-20. Week 202637 is
partial (5 days pw2d, 6 days c2d).

### Trajectory
| Metric (28d) | pw2d 09-01 | **pw2d 09-21** | c2d 09-01 | **c2d 09-21** |
|---|---|---|---|---|
| Pages w/ impressions | 314 | **386** | 253 | **288** |
| Impressions | 2,187 | **2,406** | 3,367 | **4,459** |
| Clicks | 14 | **17** | 28 | **26** |
| Weighted pos | 23.1 | **16.7** | 26.3 | **17.8** |
| CTR | 0.64% | **0.71%** | 0.83% | **0.58%** |

Weekly, all pages:

| wk | pw2d impr | pw2d wpos | c2d impr | c2d clicks | c2d wpos |
|---|---|---|---|---|---|
| 202634 | 577 | 29.9 | 988 | 9 | 27.2 |
| 202635 | 647 | 16.2 | 990 | 5 | 20.4 |
| 202636 | 672 | 12.2 | 1,347 | 6 | 13.8 |
| 202637 (partial) | 573 | 10.0 | 1,247 | 8 | 13.3 |

### pw2d stable cohort — the slide fully reversed
Same cohort definition as 09-01 (pages with GSC rows before 08-04, no new entrants):

| wk | impr | wpos |
|---|---|---|
| 202634 | 434 | 27.6 |
| 202635 | 450 | 16.8 |
| 202636 | 417 | 13.3 |
| 202637 | 448 | **9.9** |

The escalation trigger set on 09-01 ("two more weeks of decline → check crawl budget / sitemap / internal
links") did not fire. Close that watch.

### Do NOT read the average position — read the buckets
Impressions by position bucket, per week:

| tenant | wk | ≤10 | 11–20 | 21–50 | 50+ |
|---|---|---|---|---|---|
| pw2d | 202634 | 196 | 95 | 130 | 156 |
| pw2d | 202635 | 363 | 149 | 83 | 52 |
| pw2d | 202636 | 427 | 157 | 81 | 7 |
| pw2d | 202637 | 464 | 71 | 34 | 4 |
| c2d | 202634 | 385 | 201 | 135 | 267 |
| c2d | 202635 | 507 | 229 | 110 | 144 |
| c2d | 202636 | 921 | 211 | 161 | 54 |
| c2d | 202637 | 849 | 283 | 86 | 29 |

Two things happened at once, on both tenants, starting the week of 08-30:
1. **Deep (50+) impressions all but vanished** (pw2d 156 → 4, c2d 267 → 29). That alone flatters the
   weighted average and is not a ranking gain.
2. **Page-one impressions more than doubled** (pw2d 196 → 464/wk, c2d 385 → ~850–920/wk). That part is
   real visibility.

Identical timing on two unrelated niches means a **common cause** — a Google ranking or reporting change,
not anything shipped here (last deploy was `cd636cc`, 08-29, Bouncer-only). A web check found no confirmed
event for these dates (results conflated it with the Sept-2025 `num=100` reporting change), so the cause
is unattributed. Whatever it was, the honest KPI going forward is **page-one impressions and clicks**, not
weighted position.

**Clicks have not followed:** pw2d 14 → 17, c2d 28 → 26 per 28d. Doubling page-one impressions at
pos 6–9 with flat clicks is what bottom-of-page-one looks like.

### Target preset queries (14d)
| Query | 08-24 | 09-01 | **09-21** |
|---|---|---|---|
| mechanical keyboard for streamers (`?preset=streamer`) | — | — | **8.5** (109 impr, 1 click) |
| gaming headset for remote workers (`?preset=remote-worker`) | — | — | **6.4** (93 impr, 0 clicks) |
| streamer keyboards | 14.8 | 18.7 | **10.7** |
| rsi keyboard | 17.4 | 15.7 | **19.0** |
| ergonomic keyboard for programmers | 18.6 | 55.9 | **21.3** |

`/compare/mechanical-gaming-keyboards?preset=streamer` is now pw2d's biggest page (23 → 170 impr/14d,
pos 15.7 → 8.9), displacing `/product/aoc-gk330-eeydn` (112 → 52). `/compare/gaming-chat-headsets?preset=remote-worker`
went 1 → 115 impr at pos 6.4 — the headsets category was rebuilt 08-28, the only one of the two with a
plausible local cause. **93 impressions at pos 6.4 with zero clicks** is the one thing here worth a look:
check that page's title/snippet in a live SERP before concluding anything.

14-day surface split: pw2d compare **352 impr / 1 click / wpos 9.1** (was 143 / 1 / 41.3); c2d compare
473 / 3 / 19.0 (was 599 / 6 / 42.3). c2d's compare clicks did **not** hold a third period at ~6 (Q2 from
09-01: answer is no — 3).

### `/best/` pages — 8 of 11 now have rows
New since 09-01: pw2d gaming-chat-headsets (08-31, pos 6.5) and c2d **manual-coffee-grinders** (09-07 —
the 31-day outlier finally appeared: 10 impr, 1 click). Still silent: c2d cold-brew-makers,
pour-over-drippers-brewers, semi-automatic-manual-espresso-machines. Format total to date: 306 impr /
5 clicks. Close the manual-coffee-grinders watch.

### PostHog — CORRECTION (same day): the key was never dead; we were calling the wrong region
Every check since 08-24 hit `us.posthog.com` → 401. The project is on **EU Cloud**; the same key returns
200 on `eu.posthog.com`. F37 is closed with no owner action. Lesson logged in `docs/lessons.md`.
Use `https://eu.posthog.com/api/projects/133580/query/` (HogQL) from now on.

**First engagement read, pw2d, 28 days to 09-21:**
- 85 visitors / 98 pageviews (~3 visitors a day). 73 views direct, 22 from Google (20 people) — in line
  with GSC's 17 clicks.
- Google visitors: 20 sessions, 23 pageviews → **1.15 pages per session**. They land and leave.
- **One "Check Current Price" click site-wide in 28 days; zero from Google visitors.**
- Sample is far too small for a conversion verdict. What it does settle: there is no hidden engagement
  the GSC numbers were missing.

**The real gap: coffee2decide is not tracked at all.** Its `posthog_key` tenant setting is EMPTY; PostHog
has never received a c2d event. The 08-24 plan ("c2d is past the volume floor, read its engagement") was
unachievable for a second reason nobody had seen. Owner fix, ~2 min: c2d admin → Settings → paste the
project token. Two weeks after that, c2d gives the first meaningful read.

### Decisions (2026-09-21)
- **Cancel the 09-01 "pw2d decline is genuine" escalation.** Stable cohort 27.6 → 9.9.
- **Stop using weighted position as the headline KPI.** Use page-one impressions + clicks; add the bucket
  table to every future check.
- **No new on-page specs.** The move is unattributed and three weeks old; per the decision tree this is
  "churning → wait". The authority verdict is neither confirmed nor overturned by it.
- **One cheap look authorised:** the remote-worker headsets snippet (pos 6.4, 0/93 CTR).
- **Landing-page freshness is now the bigger exposure** — 10 of 11 `/best/` pages are STALE and 6 picks are
  unbuyable (see `docs/tasks/todo.md`, 2026-09-21). The pages are starting to get impressions while
  recommending products a reader cannot buy.

### Next check (~2026-09-28, with the weekly picks run)
1. Do page-one impressions hold (pw2d ≥ 400/wk, c2d ≥ 800/wk) for a fourth week?
2. Do clicks move at all? If page-one impressions hold two more weeks with flat clicks, the question
   becomes snippet/title CTR — that would be the first on-page work justified since June.
3. Do the last three silent c2d `/best/` pages appear?

## UPDATE — 2026-10-04 check: page-one visibility HELD a fourth week on both tenants. c2d clicks finally moved (28d 26 → 39, store clicks 5 → 12); pw2d clicks did not (17 → 15) — pw2d now meets the "flat clicks" trigger for title/snippet work.

*(The ~09-28 check was skipped; this read covers two weeks. Picks runs on both tenants done today.)*

**Pipeline:** 4/4 HEALTHY. GSC through 09-29 on both tenants (no lag between them), GA4 through 10-03. No
`outbound clicks failed` in the log. Week 202639 is partial (3 days: 09-27 → 29).

### Trajectory
| Metric (28d) | pw2d 09-21 | **pw2d 10-04** | c2d 09-21 | **c2d 10-04** |
|---|---|---|---|---|
| Pages w/ impressions | 386 | **377** | 288 | **304** |
| Impressions | 2,406 | **2,278** | 4,459 | **5,653** |
| Clicks | 17 | **15** | 26 | **39** |
| Weighted pos | 16.7 | **10.8** | 17.8 | **11.5** |
| CTR | 0.71% | **0.66%** | 0.58% | **0.69%** |

### Position buckets (impressions per week)
| tenant | wk | ≤10 | 11–20 | 21–50 | 50+ | clicks |
|---|---|---|---|---|---|---|
| pw2d | 202636 | 427 | 157 | 81 | 7 | 2 |
| pw2d | 202637 | 596 | 91 | 50 | 4 | 7 |
| pw2d | 202638 | 477 | 87 | 35 | 8 | 2 |
| pw2d | 202639 (3 d) | 199 | 41 | 16 | 2 | 4 |
| c2d | 202636 | 921 | 211 | 161 | 54 | 6 |
| c2d | 202637 | 1,054 | 333 | 112 | 29 | 10 |
| c2d | 202638 | 1,304 | 365 | 71 | 14 | 19 |
| c2d | 202639 (3 d) | 851 | 143 | 28 | 2 | 4 |

Per day, page-one: pw2d 85 → 68 → 66 (holding ≥ 400/wk); c2d 151 → 186 → **284** (still rising). Q1 from
09-21 answered **yes, both**. The 09-21 partial-week figures (pw2d 464, c2d 849 for 202637) are superseded
by the full weeks above.

### Google clicks → store clicks (28d)
- **c2d: 39 → 12** (baseline 5). Product pages 7 (two RHD/Cosori/Cocinare kettles, Jura J10, Bezzera Hobby,
  Clever and Kalita drippers), `/compare/gooseneck-kettles` 2, `/best/super-automatic-espresso-machines` 1.
- **pw2d: 15 → 2** (baseline 1). `/product/hyperx-cloud-iii…`, `/product/mistel-barocco-md770…`.
- PostHog cross-check (precise `href` match to amazon.com / amzn.to / clivecoffee.com): c2d 10 clicks by
  7 people, pw2d 4 by 4 — same order as GA4.

### Surfaces (14d)
pw2d: product 654 impr / 6 clicks · compare 174 / 0 · best 27 / 0. c2d: product 2,194 / 17 · compare 468 / 5
· best 113 / 1. Product pages are ~75% of impressions and most clicks on both tenants.

### Target preset queries (14d)
pw2d (query the tenant on its own — a combined `ORDER BY tenant_id … LIMIT 20` returns only c2d rows):

| Query | 08-24 | 09-01 | 09-21 | **10-04** |
|---|---|---|---|---|
| mechanical keyboard for streamers (`?preset=streamer`) | — | — | 8.5 | **9.4** (55 impr, 0 clicks) |
| gaming headset for remote workers (`?preset=remote-worker`) | — | — | 6.4 | **6.2** (49 impr, 0 clicks) |
| streamer keyboards | 14.8 | 18.7 | 10.7 | **16.0** (1 impr) |
| rsi keyboard → "best mechanical keyboard for rsi" | 17.4 | 15.7 | 19.0 | **19.5** |
| ergonomic keyboard for programmers | 18.6 | 55.9 | 21.3 | **19.7** |

Flat: page one for the two newest preset queries, page two for the ergonomic ones; zero clicks on all. c2d's preset
pages now rank page one for their own long-tail: "best manual coffee grinders" → `?preset=traveler` 7.4
(24 impr), "durable pour over coffee maker" → `?preset=beginner` 5.7, "semi-automatic espresso for
beginners" 9.3, "koios electric kettle review" 8.8, "cold brew maker for developers" 8.9 — all 0 clicks
except one ("best collapsible coffee dripper", pos 12.5).

**Remote-worker headsets** (`/compare/gaming-chat-headsets?preset=remote-worker`): 19 → 119 → 49 impr/wk at
pos ~6.2, **0 clicks in 187 impressions** over three weeks. Live title "Best Gaming & Chat Headsets for
Remote Worker | Pw2D" (singular "Worker" — reads machine-made); description is fine. Cheap fix candidate
for the title/snippet work below, not a standalone spec.

### `/best/` pages — still 8 of 11 with rows
c2d super-automatic 193 impr / 2 clicks; gooseneck 43 / 1; manual grinders 43 / 1. pw2d mechanical keyboards
103 / 1; ergonomic 42 / 0; headsets 18 / 0; lavalier 9 / 1; podcast mics 4 / 0. Still silent: c2d
cold-brew, pour-over, semi-automatic (Q3: no).

### Traffic quality — two open questions closed
- **c2d's "5× jump" from 09-17 is not people.** GA4 sessions swing 3 → 40 a day; PostHog (EU) sees a flat
  ~4 visitors a day on c2d (53 in 13 days, 26 from google.com). GA4 sessions are bot-inflated on c2d too.
- **pw2d GA4 sessions are bot-inflated.** PostHog's only spike, 57 "direct" visitors on 09-22, is all CN,
  Chrome, single-pageview, 08:00–11:00 UTC — a crawler. **Rule: quote PostHog visitors, never GA4
  sessions, for either tenant.** GA4 stays useful only for outbound clicks (Spec 040).

### First engagement read with c2d (13 days, 09-21 → 10-04)
c2d: 53 visitors, 70 pageviews; Google visitors 28 people / 35 pageviews (**1.25 pages each**); 11
auto-opened customize drawers; **7 people clicked through to a store** (~13% of visitors). pw2d: ~5
real visitors a day outside the bot spike; 4 people clicked a store link. Small numbers, but c2d's
visitor → store rate is the first engagement figure that looks like a working funnel.

### Decisions (2026-10-04)
- **Visibility is holding; the KPI stays page-one impressions + clicks.**
- **c2d: no on-page work.** Clicks and store clicks both moved; let it run.
- **pw2d: title/snippet CTR work is now justified** (page-one held three full weeks, clicks flat). Scope it
  on **product page titles** (75% of impressions), and run it together with Spec 041's 88 product renames so
  title changes ship once and are measured once. The remote-worker title fix rides along.
- **Stop reading GA4 sessions** (bots on both tenants).

### Next check (~2026-10-11, with the weekly picks run)
1. Does c2d's page-one climb continue (≥ 1,300/wk) and do clicks hold ≥ 15/wk?
2. pw2d: baseline the product-page CTR before any title change ships.
3. Do the three silent c2d `/best/` pages appear?

### Addendum (same day) — Search Console "Merchant listings" issues, and where our stars come from
Owner screenshots: Merchant listings → **invalid** "Either price or priceSpecification should be specified
(in offers)" (c2d 2 items, pw2d 1) + warnings `hasMerchantReturnPolicy` / `shippingDetails`. URL Inspection
API (service account, read-only) on the two named c2d URLs **and a control page not in the report**
(`/product/cocinare-gooseneck-kettle-0mrlj`) shows the identical result on all three: indexed (PASS);
Product snippets valid with price warnings; Review snippets valid; **Merchant listings ERROR**. Cause:
`SeoSchema::forSelectedProduct` emits an `Offer` without `price` (Spec 019 policy) on every product page —
the count will grow as Google classifies more pages. It is not a ranking issue; the price-less Offer earns
nothing (PRODUCT_SNIPPETS 28d: c2d 216 impr / 0 clicks, pw2d 19 / 0).

**The bigger finding — the stars.** Search appearance, last 28 days (GSC API):

| tenant | total impr / clicks | REVIEW_SNIPPET impr / clicks |
|---|---|---|
| c2d | 5,920 / 41 | **2,922 / 26** |
| pw2d | 2,481 / 17 | **1,432 / 14** |

Our `review` carries no `reviewRating` (Spec 022 §5.2), so the stars come from `aggregateRating`, which is
**Amazon's rating and review count** — on product pages (`SeoSchema.php:233`) and on every rated pick in
compare/best ItemLists (`:582`). Google's review-snippet guidelines (checked 2026-10-04): *"Don't aggregate
reviews or ratings from other websites"* and *"Ratings must be sourced directly from users"*; violations
may lead to a manual action. So the markup that sits on half our impressions and most of our clicks is the
one Google's rules forbid. Decision for the owner (see todo): replace it with a rating of our own that is
visible on the page, remove it, or keep the risk.

## UPDATE — 2026-10-15 check: c2d clicks up again (28d 39 → 67) on a higher click rate, not more visibility. pw2d flat. A burst of deep (50+) impressions on three compare pages, same days on both tenants, is outside noise — the average position is unreadable this week.

*(The ~10-11 check ran four days late; weekly picks run still not done this week.)*

**Pipeline:** 4/4 HEALTHY. GSC through 10-12 on both tenants (no lag between them), GA4 through 10-14. No
`outbound clicks failed` or other SEO errors in the log. Week 202641 is partial (2 days: 10-11 → 12).

### Trajectory
| Metric (28d) | pw2d 10-04 | **pw2d 10-15** | c2d 10-04 | **c2d 10-15** |
|---|---|---|---|---|
| Pages w/ impressions | 377 | **417** | 304 | **322** |
| Impressions | 2,278 | **4,754** | 5,653 | **7,446** |
| Clicks | 15 | **12** | 39 | **67** |
| Weighted pos | 10.8 | **28.8** ⚠️ | 11.5 | **16.4** ⚠️ |
| CTR | 0.66% | **0.25%** ⚠️ | 0.69% | **0.90%** |

⚠️ Impressions, weighted position and pw2d's CTR are distorted by the deep-impression burst below — read the
buckets.

### Position buckets (impressions per week)
| tenant | wk | ≤10 | 11–20 | 21–50 | 50+ | clicks |
|---|---|---|---|---|---|---|
| pw2d | 202638 | 477 | 87 | 35 | 8 | 2 |
| pw2d | 202639 | 342 | 140 | 34 | 7 | 4 |
| pw2d | 202640 | 478 | 258 | 593 | 814 | 4 |
| pw2d | 202641 (2 d) | 137 | 23 | 272 | 758 | 1 |
| c2d | 202638 | 1,304 | 365 | 71 | 14 | 19 |
| c2d | 202639 | 1,276 | 307 | 98 | 7 | 10 |
| c2d | 202640 | **1,333** | 497 | 155 | 480 | **23** |
| c2d | 202641 (2 d) | 346 | 173 | 26 | 356 | 11 |

Page-one held on both: c2d 1,333/wk (≥ 1,300 ✓) with 23 clicks (≥ 15 ✓, best week yet); pw2d back to 478 after a
342 dip, clicks 4/wk (flat).

**The deep-impression burst.** 50+ impressions went from ~2/day to 150–400/day on **both tenants on the same days**
(10-05, 10-06, then steadily from 10-09). Almost all of it sits on three compare pages, each for one broad query at
pos 50–60: c2d `/compare/manual-coffee-grinders` 809 ("comparison coffee grinder", pos 61); pw2d
`/compare/mechanical-gaming-keyboards?preset=pro-gamer` 799 (pos 51) and the base page 715 (pos 52). Same days on
both tenants, no deploy touching compare pages → an outside cause (Google-side, or something paging deep into
results). Not visibility; ignore it, and keep ignoring `wpos` until it goes.

### What moved c2d — click rate on product pages
c2d product pages, page-one only: impressions flat (~960–1,050/wk since 202638), clicks 7 → 6 → **16** (202640) →
7 in 2 days. Page-one CTR ~0.6% → **1.7%**. The jump starts the week Spec 042 Phase A shipped (10-04: our own
rating replaces Amazon's in markup) — **coincidence until the Spec 042 read (~10-25) shows what Google now
displays**. Clicks (28d) by page: kettles (RHD 10, Epeios 7), ECM Mechanika Max II 6, Profitec Drive 5,
`/compare/manual-coffee-grinders?preset=traveler` 5, `/best/super-automatic` 3, Coletti Crag 3.

**pw2d product-page CTR baseline (Q2, before any title change):** 09-06 → 10-12, 17 clicks in 2,526 impressions =
**0.67%** (page-one only: 7 / 1,696 = 0.41%). c2d for comparison, same window: 61 / 6,884 = 0.89%.

### Google clicks → store clicks (28d)
- **c2d: 67 → 16** (10-04: 12). ECM Mechanika Max II 2, RHD kettle 2, `/compare/gooseneck-kettles` 2, plus ten pages
  with 1 each (Jura J10, Quick Mill Pippa, Bezzera Hobby, three kettles, three drippers, `/best/super-automatic`).
- **pw2d: 12 → 1** (10-04: 2). `/product/mistel-barocco-md770…` on 09-22.

### Estimated affiliate revenue (PostHog, 28d window; c2d tracked from 09-21 = 24 days, scaled ×30/24)
- **c2d ≈ $17/month** (Amazon $3 from 14 clicks on $18–680 items; **Whole Latte Love $15** from 5 clicks: ECM
  Mechanika Max II ×2 at $2,249, ECM Synchronika II $3,599, Jura J10 Twin $3,799, Quick Mill Pippa $999). The 10-04
  baseline was ≈ $20 on 13 days — flat. Still Whole Latte Love's high-ticket clicks that carry it (~85%).
- **pw2d ≈ $0.4/month** (3 Amazon clicks, $46–150 keyboards).
- **Trigger ($50/month for ~a month): not met, 0 of 4 weeks.**
- PostHog visitors (28d): c2d 108 people / 166 pageviews, 67 from Google (10-04: ~4/day → now ~4.5/day); pw2d 103,
  13 from Google.

### Target preset queries (14d, positions ≤ 50)
pw2d:

| Query | 09-21 | 10-04 | **10-15** |
|---|---|---|---|
| mechanical keyboard for streamers (`?preset=streamer`) | 8.5 | 9.4 (55 impr) | **13.0** (4 impr) |
| gaming headset for remote workers (`?preset=remote-worker`) | 6.4 | 6.2 (49 impr) | **~9** (13 impr) |
| rsi keyboard (`?preset=rsi-sufferer`) | 19.0 | 19.5 | **9.9** (17 impr) |
| ergonomic keyboard for programmers | 21.3 | 19.7 | **12.8** (+ "…for developers" 7.5, 13 impr) |

The two pw2d preset pages that reached page one in September have faded: streamer 70 → 11 → 5 → 2 impr/wk,
remote-worker 49 → 2 → 6 → 7, both slipping to pos ~10–11. Zero clicks ever on either.

c2d (all page one, all 0 clicks): "lightweight pour over coffee maker" `?preset=traveler` 6.8 (61 impr), "epeios
kettle review" `?preset=tea-drinker` 6.5 (48), "koios electric kettle review" 8.8 → 8.2, "durable pour over coffee
maker" 5.7 → 3.3, semi-automatic for hobbyists 9.3 → 8.3.

### `/best/` and `/vs/` pages
- c2d `/best/`: super-automatic 71 impr / 2 clicks (pos 7.3), manual grinders 48 / 1, gooseneck 23 / 1. **Still
  silent: cold-brew, pour-over, semi-automatic** (Q3: no — semi-automatic was rebuilt 10-05 and still has no row).
- pw2d `/best/`: all 5 have rows; mechanical keyboards 466 impr at 32.0 (inflated by the deep burst), the rest
  7–22 impr at pos 6–10.
- `/vs/` pilot: both pages **indexed** (URL Inspection API, PASS, "Submitted and indexed", crawled 10-05, Google
  canonical = ours); **0 impressions** through 10-12. Normal for week one; gate is ~11-16.

**PostHog health (10-15):** events arriving on both hosts through today; 109 session recordings in 28d; heatmaps and
web vitals on; no data-warehouse sources connected. c2d 2–9 people/day (quieter 10-12 → 14: 4, 4, 2); pw2d ~1/day.
First-ever `preset_applied` events on c2d (7, 10-11/12 — the event has existed since `357ad25`, nobody had clicked a
preset before). 2 `$rageclick` on c2d (10-02, 10-05).

### Decisions (2026-10-15)
- **c2d: still no on-page work.** Clicks up 72% on the same visibility. Find out why at the Spec 042 read
  (~10-25): if Google now shows our own rating as stars, that is the likely cause.
- **pw2d: unchanged — the title/snippet work stays queued behind the Spec 042 read** (Phase B: titles + 88 renames
  ship once, measured once against the 0.67% baseline above).
- **Ignore the deep-impression burst**; do not quote `wpos` or total impressions while it lasts.
- **Affiliate trigger not met** (c2d ≈ $17). No action.

### Next check (~2026-10-22, with the weekly picks run)
1. Has the deep burst gone? (If it persists, the bucket table remains the only honest read.)
2. Does c2d hold ≥ 15 clicks/wk at the higher click rate, or was 202640 a one-off?
3. Do the `/vs/` pages get their first impressions?
4. Spec 042 read ~10-25: what Google shows on product pages now (stars from our rating?) — explains, or not, c2d's CTR jump.

### Addendum (same day) — "Not indexed" growing in Search Console: mostly harmless, two cheap fixes
Owner screenshots (Page indexing, last update 10-09): **pw2d** 593 indexed / 3.24K not (alternate with canonical
2,551 ↑, 404 311, crawled-not-indexed 262, redirect 110, other 4xx 10); **c2d** 312 indexed / 217 not (alternate
101 ↑, 404 67, crawled-not-indexed 43, redirect 3, other 4xx 3). Sitemaps: pw2d 879 URLs (842 products), c2d 499
(454 products, 2 `/vs/`) → ~65% of sitemap URLs indexed on both.

Real Googlebot (66.249.*, nginx logs 10-01 → 10-15, 3,898 requests; another ~2,500 "Googlebot" hits were scanners
probing `.git`/`.env`): product pages 910 plain + **853 with `?limit=24…120`**; compare 20 plain + 87 with a query.
Cause: "Show More Matches" is a real link (`fullUrlWithQuery(['limit' => +12])`, kept crawlable on purpose) and
product pages render the same grid, so each product page links a chain of `?limit=` copies; the canonical points
to the plain URL, so Google files them as alternates. Harmless for ranking, but **half of Google's product-page
crawl goes to copies** — and Spec 042 waits on Google re-crawling the real pages.

- **404s are clean:** 23 removed product paths hit by Googlebot (deliberate 410 for hidden products, plus 404s);
  **none is in a sitemap**; no `limit=` URL in a sitemap.
- **robots.txt returns HTTP 404 on both domains** with the right body: nginx `location = /robots.txt` has no
  fallback, `error_page 404 /index.php` renders the Laravel route but keeps the status. Google treats a 404
  robots.txt as "no rules": `Disallow: /livewire/` and the `Sitemap:` line are ignored (sitemaps are submitted in
  GSC, so discovery is unaffected). Googlebot's `/livewire/update` calls already fail (302/405), so blocking them
  changes nothing visible.
- **Crawled – currently not indexed** (pw2d 262 ≈ 30% of products, c2d 43) is Google's quality call on thin
  product pages — the existing "product page content depth" item, not a new problem.
- **robots.txt FIXED same day (owner OK):** `try_files $uri /index.php?$query_string;` added to the nginx
  `location = /robots.txt` block (backup `/root/backups/nginx-pw2d.com.2026-10-15-before-robots-fix`), `nginx -t`
  passed, reloaded. Both domains now 200, `text/plain`, correct body; home, sitemap, a `/vs/` page 200; unknown
  product still 404. Livewire's script is served from `/vendor/livewire/`, so the now-active `Disallow: /livewire/`
  does not block rendering.

### Addendum (same day) — `/vs/` pages and ChatGPT referrals
- **`/vs/` status (URL Inspection, 10-15):** both PASS, "Submitted and indexed", crawled 10-05 (mobile), fetch
  successful, Breadcrumbs rich result detected. Googlebot fetched GO vs Silvia again 10-12 and 10-14 (nginx).
  **0 impressions 10-01 → 10-15 even with GSC fresh data** — normal for weeks 1–2; gate ~11-16.
- **Broken share image:** `og:image` on both home pages and every `/vs/` page is the relative path
  `tenants/logos/….png` (`tenant_seo('default_image')`); crawlers request `/vs/tenants/logos/…` → 404 (the only
  404s on `/vs/`). `/best/` and product pages use an absolute product image. Todo item added.
- **ChatGPT sends readers, filed as "direct".** PostHog, 28d, `utm_source=chatgpt.com` in the URL: c2d
  `/best/super-automatic-espresso-machines` 5 people (from 09-24), `/vs/profitec-go-vs-rancilio-silvia` **2 people on
  10-07 and 10-08 — two days after publishing**, `/best/semi-automatic` 1. ~8 of c2d's 108 visitors (~7%). The 10-05
  "search engines and direct only" referrer read missed these: ChatGPT strips the referrer and only the UTM tag
  shows it. Count `utm_source` in every future referrer read.
- **Do `/best/` guides send readers to product pages? Not yet (PostHog, by session, 09-13 → 10-15).** 17 real visits
  (c2d 15, pw2d 2; super-automatic guide 11 of them): **0 went to a product page**; 12 left without a click; 1 clicked
  straight to Amazon (Philips 4400); 1 went guide → compare (`?focus=` link) → Whole Latte Love (ECM Synchronika II);
  1 came the other way (product → guide → compare). nginx shows 14 "guide → product" requests, but all are one
  scraper on 10-11 (pw2d ergonomic picks, rotating proxy IPs, minutes apart) — not people. Too small to redesign on;
  re-read at ~50 guide visits. Pick cards link the product page from title, image and a text link (`_pick-card.blade.php:61`, `:140`).

### Addendum (same day) — "Product snippets" valid items fell ~62 → 26 on c2d: expected, and not a loss
Owner screenshot (GSC Shopping → Product snippets, last update 10-14): valid items stepped down from ~62 to 26 since
early October; 0 invalid; 2 items with price/priceCurrency warnings.
- **Cause = Spec 042 Phase A working as designed.** URL Inspection: `/best/` and `/compare/` pages last crawled before
  10-04 still carry **6–12 Product-snippet items each** (one per pick, built on Amazon's `aggregateRating`, e.g.
  `/compare/manual-coffee-grinders` ×12, `/best/gooseneck-kettles` ×7); re-crawled ones (`/best/manual-coffee-grinders`,
  `/compare/gooseneck-kettles`, `/compare/super-automatic…` on 10-14) carry Breadcrumbs only. The count falls as list
  pages are re-crawled.
- **Those items earned nothing:** search appearance 09-01 → 10-03, list pages with product-snippet appearance:
  compare 6 impr, best 17 impr, **0 clicks**.
- **Product pages kept their stars (our rating):** re-crawled product pages (6 of 10 inspected: Mechanika Max II,
  J10, Cocinare, Chefman, Pippa, Clever) PASS with Product snippets + Review snippets, no warnings, and no Merchant
  listings error. Pages not re-crawled since 10-01 (RHD, Epeios, Profitec Drive, Coletti) still show the old
  price warnings + Merchant listings error — the 2 warnings in the report; they clear on re-crawl.
- **Early CTR read (supports Spec 042, formal read ~10-25):** product-page REVIEW_SNIPPET, 09-01 → 10-03 3,557 impr /
  30 clicks (0.84%, ~108 impr/day) vs 10-05 → 10-14 1,594 impr / 23 clicks (**1.44%**, ~159 impr/day). The "after"
  window still mixes in not-yet-recrawled pages with Amazon stars.
- **All 463 c2d live product pages emit `reviewRating`;** pw2d 804 do, **38 don't** (a feature unscored — e.g. Shure
  Centraverse Lavalier, Rode RODElink LAV, Redragon K631), so those can't show stars.
- **"Merchant opportunities → Shopping tab" (owner screenshot, ~261 products found): not eligible, ignore.** Merchant
  Center requires products purchasable on our site and forbids affiliate links outside the EEA/UK/CH CSS programme;
  it would also need a price feed (forbidden by the Spec 019 / Associates policy). Recorded in memory `seo-schema-policy`.

## UPDATE — 2026-10-24 check: Spec 042 passes on both tenants (our own stars kept; c2d star CTR 0.89% → 1.66%). c2d clicks at a new high pace. The deep-impression burst is gone. pw2d product pages are slipping off page one since ~10-13 — real, small, cause unknown.

*(Due ~10-22; run two days late, during the c2d weekly picks run.)*

**Pipeline:** 4/4 HEALTHY. GSC through 10-21 on both tenants (no lag between them), GA4 through 10-23. No SEO
errors in the log. Week 202642 is partial (4 days: 10-18 → 21). Stored product-page totals match the GSC API
exactly (pw2d 10-15 → 21: 504 impr / 4 clicks both ways), so the pw2d drop below is not lost rows.

### Trajectory
| Metric (28d) | pw2d 10-15 | **pw2d 10-24** | c2d 10-15 | **c2d 10-24** |
|---|---|---|---|---|
| Pages w/ impressions | 417 | **429** | 322 | **389** |
| Impressions | 4,754 | **5,380** | 7,446 | **8,338** |
| Clicks | 12 | **14** | 67 | **78** |
| Weighted pos | 28.8 | **32.7** ⚠️ | 16.4 | **17.3** ⚠️ |
| CTR | 0.25% | **0.26%** | 0.90% | **0.94%** |

⚠️ The 28-day window still holds the deep burst (10-05 → 10-17); `wpos` readable again from the next check.

### Position buckets (impressions per week)
| tenant | wk | ≤10 | 11–20 | 21–50 | 50+ | clicks (≤10) |
|---|---|---|---|---|---|---|
| pw2d | 202640 | 478 | 258 | 593 | 814 | 4 (2) |
| pw2d | 202641 | 355 | 188 | 534 | 1,253 | 3 (2) |
| pw2d | 202642 (4 d) | **109** | 88 | 47 | 24 | 3 (1) |
| c2d | 202640 | 1,333 | 497 | 155 | 480 | 23 (17) |
| c2d | 202641 | 1,169 | 632 | 184 | 576 | 23 (16) |
| c2d | 202642 (4 d) | **781** | 327 | 123 | 18 | **20 (14)** |

- **Deep burst over on both tenants the same week** (50+: c2d 576 → 18, pw2d 1,253 → 24 in 4 days) — Google-side,
  as read on 10-15.
- **c2d:** page-one ~195/day (≈ 1,370/wk pace, best yet), 20 clicks in 4 days (≈ 35/wk pace). Holds ≥ 15/wk ✓.
- **pw2d page one is sliding:** ~65/day (10-08 → 12) → ~48 (10-13 → 17) → **~27 (10-18 → 21)**. All in product
  pages (page-one 288/wk → 89 in 4 days; pages on page one ~140 → 44), spread thin — ~100 product pages each lose
  a few impressions, no single page collapses. Total product impressions hold (~47–72/day), so pages are moving
  from page one to page two, not leaving the index (5 of the losers URL-inspected: all "Submitted and indexed").
  c2d got the same deploys and is fine → not our code. Cause unknown; small numbers; one more week before acting.

### Spec 042 read — product pages, GSC API (`searchAppearance`)
| tenant | window | all product pages | with stars (REVIEW_SNIPPET) | without stars |
|---|---|---|---|---|
| c2d | 09-06 → 10-03 (baseline) | 5,133 / 33 | 3,263 / 29 (0.89%, 116/day) | 1,870 / 4 (0.21%) |
| c2d | 10-05 → 10-14 | 2,174 / 28 | 1,640 / 24 (1.46%, 164/day) | 534 / 4 (0.75%) |
| c2d | 10-15 → 10-21 | 1,705 / 27 | 1,444 / 24 (**1.66%**, 206/day) | 261 / 3 (1.15%) |
| pw2d | 09-06 → 10-03 (baseline) | 1,825 / 14 | 1,419 / 13 (0.92%, 50/day) | 406 / 1 (0.25%) |
| pw2d | 10-05 → 10-14 | 803 / 4 | 710 / 4 (0.56%, 71/day) | 93 / 0 |
| pw2d | 10-15 → 10-21 | 504 / 4 | 422 / 4 (**0.95%**, 60/day) | 82 / 0 |

- **Stars kept on both tenants, now from our own rating.** Acceptance (spec §Rollout 4): "stars kept and CTR within
  ~25% of baseline" → **met** — c2d far above, pw2d 0.71% over 10-05 → 21 (−23%, on 8 clicks). **Phase B
  (pw2d titles + 88 renames) is unblocked.**
- The non-star CTR on c2d also rose (0.21% → 1.15%, but on 3–4 clicks), so not all of c2d's gain is the stars.
- Other appearances on product pages 10-15 → 21: PRODUCT_SNIPPETS c2d 30, pw2d 13; MERCHANT_LISTINGS c2d 1 (draining).
- **URL Inspection (10-24):** the 4 c2d pages (Epeios, Mechanika Max II, RHD, KINGrinder P2) PASS with Product
  snippets + Review snippets, no Merchant listings; re-crawled 10-05 → 10-18. pw2d: Corne v4.1 and Turtle Beach
  Recon 200 (crawled 10-13/10-20) PASS the same way; **Keychron K8 HE, Razer BlackWidow V4 TKL, AULA F99S — last
  crawled 09-19, 09-04, 08-31 — still FAIL on the old Merchant listings markup.** pw2d product pages are re-crawled
  slowly; the `?limit=` crawl check (~10-29) shows whether the fix freed crawl for them.

### Google clicks → store clicks (28d)
- **c2d: 78 → 19** (10-15: 16). Epeios kettle 2, RHD kettle 2, ECM Mechanika Max II 2, `/compare/gooseneck-kettles` 2,
  then 1 each: Bezzera Hobby, Mecity, Soma, Quick Mill Pippa, Clever dripper, Cocinare, `/compare/pour-over`, Kalita,
  Hario V60 Fit, Creano, `/best/super-automatic`. Kettles are 10 of 19.
- **pw2d: 14 → 2** (Keychron K8 HE, Micropack split keyboard).

### Estimated affiliate revenue (PostHog, 28d; c2d now fully tracked, ×30/28)
- **c2d ≈ $13/month** (Whole Latte Love $9 from 4 clicks: Synchronika II $3,599, Mechanika Max II ×2 $2,249, Pippa
  $999; Amazon $4 from 18 clicks, $18–1,748 — one De'Longhi Eletta Explore click today carries half the Amazon
  figure). Down from $17 (10-15) and $20 (10-04): one fewer high-ticket Whole Latte Love click.
- **pw2d ≈ $0.3/month** (3 Amazon clicks, $46–140 keyboards).
- **Trigger ($50/month for ~a month): not met, 0 of 4 weeks.**
- PostHog visitors (28d, raw — internal filter not applied in HogQL): c2d 149 people / 218 pageviews, 97 from
  Google, 7 from ChatGPT (`utm_source`); pw2d 58 people, 20 from Google.

### Target preset queries (14d, positions ≤ 50)
pw2d:

| Query | 10-04 | 10-15 | **10-24** |
|---|---|---|---|
| ergonomic keyboard for programmers / developers (`?preset=programmer`) | 19.7 | 12.8 / 7.5 | **10.0 / 10.0** (32 impr) |
| rsi keyboard (`?preset=rsi-sufferer`) | 19.5 | 9.9 | **10.7** (3 impr; "best mechanical keyboard for rsi" 20.3) |
| mechanical keyboard for streamers (`?preset=streamer`) | 9.4 | 13.0 | **gone** (no row ≤ 50) |
| gaming headset for remote workers (`?preset=remote-worker`) | 6.2 | ~9 | **gone** |

c2d (all 0 clicks): "pour over coffee maker for short people" `pour-over?preset=beginner` **2.8** (42 impr),
"lightweight pour over coffee maker" `?preset=traveler` 5.2 (32), "…for cyclists" 5.8 (27), "gooseneck kettle for
tea" `?preset=tea-drinker` 7.9 (15), "semi-automatic espresso for beginners" 5.3, "epeios kettle review" 7.0.

### `/best/` and `/vs/` pages (14d)
- **All six c2d `/best/` guides have rows now** — cold-brew (30 impr, pos 9.2), pour-over (9, 10.6) and
  semi-automatic (1, from 10-20) for the first time; super-automatic 28 / 9.6, grinders 33 / 15.3, gooseneck 21 / 12.1.
  0 clicks in 14 days (super-automatic had 2 in the prior window).
- pw2d `/best/`: mechanical keyboards 605 impr at 31.9 (1 click), the rest 2–16 impr at pos 6.5–16.4.
- **`/vs/` first impressions, 10-20:** "profitec go vs rancilio silvia" **pos 8.1–8.8 — page one** (30 impr in 2
  days); "breville barista express vs pro" pos 22–31 (9 impr). Gate ~11-16 (≥ 2 of 5 on page one): 1 of 2 so far,
  three Jura pages still unwritten.

### Decisions (2026-10-24)
- **Spec 042 done; Phase B (pw2d product titles + 88 renames) can start.** It is also the one queued lever for pw2d's
  page-one slide — ship once, measure against the 0.67% product-CTR baseline.
- **pw2d slide: watch one more week**, no other new on-page spec. If page-one product impressions stay ≤ ~30/day,
  look at what changed for pw2d only (crawl rate, the 3 FAIL pages' last-crawl dates, index counts in GSC).
- **c2d: no on-page work.** Clicks at a new high on flat-to-rising visibility.
- **Affiliate trigger not met** (c2d ≈ $13). No action.

### Next check (~2026-10-29, with the `?limit=` crawl count and the next weekly picks run)
1. pw2d page-one product impressions: still ~27/day, or recovering?
2. c2d: does the ~35 clicks/wk pace hold for a full week?
3. `/vs/`: does GO vs Silvia stay on page one; does Express vs Pro climb?
4. Do the three pw2d FAIL pages get re-crawled after the `?limit=` fix?

### Addendum 2026-10-29 — `?limit=` crawl count (real Googlebot 66.249.*, nginx 10-16 → 10-29 09:30 UTC)
- **The fix works.** Product-page `?limit=` fetches: 853 in 10-01 → 10-15 → 170 in 10-16 → 10-28, ~7/day in the last
  week. Live product pages on both domains link no `?limit=` URL. The 134 product paths still fetched with `limit=`
  are URLs Google already knew; the count is draining.
- **The freed fetches did not go to real product pages.** Plain product fetches: 910 in 10-01 → 10-15, 813 in
  10-16 → 10-28 (both ~60/day). All real-Googlebot requests fell from 3,898 (10-01 → 10-15) to ~1,750 (10-16 → 10-28).
- **Coverage, 10-16 → 10-29:** pw2d 266 of 912 live product pages fetched at least once (~29%); c2d 207 of 526 (~39%).
- **Question 4 answered: no.** The three pw2d FAIL pages (Keychron K8 HE, Razer BlackWidow V4 TKL, AULA F99S; any
  listing of those names) have had no Googlebot fetch since 10-16. "Request indexing" in URL Inspection is the lever.
- **Spec 042 Phase B read:** 40 pw2d product pages were fetched between the 10-28 switch and 10-29 09:30. At ~29% per
  two weeks, most pw2d product pages will not have been re-read by 11-18. So the read should compare pages fetched after
  10-28 with the rest, which needs that fetch list. nginx keeps 14 days, so the 10-28 → 11-04 fetches are deleted
  before 11-18 unless the list is saved or retention is raised.
- GSC "Alternate page with proper canonical" count not read: the Page indexing report is not in the API.
- **Later 10-29:** URL Inspection API: **4** FAIL pages, not 3. Both Keychron K8 HE listings fail (`-3b750` crawled
  09-19, `-nqjld` 09-17), plus AULA F99S (08-31) and Razer BlackWidow V4 TKL (09-04); a third K8 HE listing (`-white-r9bes`)
  is "URL is unknown to Google". All five were sent to the owner for "Request indexing". nginx log retention raised 14 →
  60 days (`/etc/logrotate.d/nginx`, backup `/root/backups/logrotate-nginx-before-60d-2026-10-29`), so the Phase B read
  on 11-18 can use the fetch list without saving it by hand.

## UPDATE — 2026-11-02 check: impressions this week are bot-inflated (templated "{brand} {category} review 2026" queries on both tenants), so visibility can't be read; clicks are the honest signal — c2d 28d clicks 78 → 103, pw2d 14 → 11. `/vs/` GO vs Silvia on page one with its first clicks. Wait a week.

*(Due ~10-29/31; run 11-02, during the weekly picks runs.)*

**Pipeline:** 4/4 HEALTHY. GSC through 10-30 on both tenants (no lag between them), GA4 through 11-01. No SEO errors and no
`outbound clicks failed` in the log. Week 202643 is partial (6 days: 10-25 → 30).

### Bot impressions — read this before any number below
Page-one impressions jumped the same week on both tenants (c2d 1,488 → 6,006, pw2d 189 → 759), almost all on two guides,
with 0 clicks. GSC API, per query, 10-25 → 30:
- `/best/cold-brew-makers` (c2d): 4,599 impressions over 140 queries; **"lenovo cold brew maker review 2026" 3,561**, "hp cold
  brew maker review 2026" 586 — 25 templated queries = 4,221 (92%). Before 10-25 the same queries ran at ~5/day.
- `/best/mechanical-gaming-keyboards` (pw2d): 623 over 62 queries; **"garmin mechanical keyboard review 2026" 410**, plus "best
  rust proof / unbreakable / bodybuilders / athletes mechanical keyboard" — 22 such queries = 492 (79%).
- The same pattern sits at lower volume on compare pages ("stroller vs pour over coffee maker", "chicco tea kettle review 2025",
  "cold brew maker vs smart lock"). Brand × category nonsense at a steady position with 0 clicks = automated queries (SEO
  tools / scrapers), not readers. Both tenants, same week → not our work.
- **Rule for future reads:** when a page's impressions jump several-fold, read its queries through the GSC API before
  believing it; the stored `gsc_top_query` is only the day's top query.

### Trajectory
| Metric (28d) | pw2d 10-24 | **pw2d 11-02** | c2d 10-24 | **c2d 11-02** |
|---|---|---|---|---|
| Pages w/ impressions | 429 | **413** | 389 | **408** |
| Impressions | 5,380 | **6,161** (4,774 without the 2 guides) | 8,338 | **14,606** (9,908 without) |
| Clicks | 14 | **11** | 78 | **103** |
| Weighted pos | 32.7 | **31.9** (34.9 without) | 17.3 | **14.5** (16.8 without) |
| CTR | 0.26% | **0.18%** ⚠️ | 0.94% | **0.71%** ⚠️ |

⚠️ CTR falls only because of the bot impressions; clicks are the number to trust this week.

### Position buckets (impressions per week; 202643 = 6 days)
| tenant | wk | ≤10 | 11–20 | 21–50 | 50+ | clicks (≤10) |
|---|---|---|---|---|---|---|
| pw2d | 202641 | 355 | 188 | 534 | 1,253 | 3 (2) |
| pw2d | 202642 | 189 | 158 | 104 | 71 | 3 (1) |
| pw2d | 202643 raw | 759 | 328 | 125 | 119 | 1 (1) |
| pw2d | 202643 without the 2 guides | **337** | 146 | 88 | 119 | 1 (1) |
| c2d | 202641 | 1,169 | 632 | 184 | 576 | 23 (16) |
| c2d | 202642 | 1,488 | 607 | 263 | 42 | **40 (30)** |
| c2d | 202643 raw | 6,006 | 1,213 | 202 | 52 | 23 (20) |
| c2d | 202643 without the 2 guides | **1,989** | 623 | 202 | 52 | 23 (20) |

- **c2d clicks:** the full week 10-18 → 24 made **40**, a new high (Q2 answered: the ~35/wk pace held). 10-25 → 30: 23 in 6
  days (~27/wk pace). Page-one impressions rose while clicks fell, so part of the "clean" rise is bot traffic too.
- **pw2d product pages, page one per day:** 10-18 → 24 ~21/day; 10-25 → 30: 28, 61, 61, 30, 15, 14. Not readable through
  the bot noise; the last two days are the lowest yet. Phase B titles have been live since 10-28; read on 11-18 as planned (Q1
  open).

### Google clicks → store clicks (28d)
- **c2d: 103 → 21** (10-24: 78 → 19). `/compare/pour-over` 3, ECM Mechanika Max II 2, Bezzera LUCE S PID 2, then 1 each: Bezzera
  BZ10, Matrix DE, Quick Mill Pippa, Alexander Greek mill, Timemore Chestnut Xlite, Mecity, Soma, Hario V60 Fit, Greater Goods,
  Epeios, RHD, Clever dripper, `/compare/gooseneck`, `/compare/super-automatic`.
- **pw2d: 11 → 3** (Keychron K8 HE, Micropack split keyboard, `/compare/gaming-chat-headsets`).

### Estimated affiliate revenue (PostHog, 28d, ×30/28)
- **c2d ≈ $17/month** (Whole Latte Love $14 from 7 clicks, $999–2,999 machines: Mechanika Max II ×2, Matrix DE, Sole, LUCE S,
  BZ10, Pippa; Amazon $3 from 14 clicks, $20–1,748 — the De'Longhi Eletta Explore click is 73% of the Amazon figure). Up from
  $13 (10-24).
- **pw2d ≈ $0.3/month** (3 Amazon clicks: HyperX Cloud III $70, Keychron K8 HE $130, Micropack $46).
- **Trigger ($50/month for ~a month): not met, 0 of 4 weeks.**

### Target preset queries (14d, positions ≤ 50)
pw2d:

| Query | 10-15 | 10-24 | **11-02** |
|---|---|---|---|
| ergonomic keyboard for programmers / developers (`?preset=programmer`) | 12.8 / 7.5 | 10.0 / 10.0 | **8.4 / 13.6** (12 + 8 impr) |
| rsi keyboard (`?preset=rsi-sufferer`) | 9.9 | 10.7 | **11.3** (10) |
| best (mechanical) keyboard for streamers (`?preset=streamer`) | 13.0 | gone | **11.1 / 9.9** (21 + 7) — back |
| gaming headset for remote workers (`?preset=remote-worker`) | ~9 | gone | **12.1** (22) — back |

c2d (all 0 clicks): "best pour over coffee maker for beginners" `?preset=beginner` **8.3** (32; "…for short people" 2.8 gone),
"best durable pour over coffee maker" `?preset=traveler` 3.1 (28), "best lightweight…" 9.3 (5.2), "travel friendly" 9.0,
"semi-automatic espresso for beginners" 6.0 (5.3), "gooseneck kettle for tea" 7.3 (7.9).

### `/best/` and `/vs/` pages (14d)
- **`/vs/profitec-go-vs-rancilio-silvia`: 200 impr, 5 clicks, pos 7.5** — holds page one and has its first clicks (Q3 ✓).
  Express vs Pro 43 impr at 20.4 (was 22–31), climbing slowly. Gate ~11-16 (≥ 2 of 5 on page one): 1 of 2, three Jura
  pages unwritten.
- c2d `/best/` without cold brew: pour-over 39 / 9.3, semi-automatic 32 / 7.8 (1 click), super-automatic 27 / 17.1,
  gooseneck 24 / 8.9, grinders 33 / 36.9.
- pw2d `/best/`: ergonomic 28 / 9.5, podcast mics 10 / 7.6, headsets 7 / 7.7, lavalier 7 / 5.4. Mechanical keyboards was
  rebuilt 11-01 — expect churn there for 1–3 weeks.

### Decisions (2026-11-02)
- **Ambiguous → wait one week, no new on-page spec.** Impressions are polluted by bot queries; judge by clicks and by the
  target queries' positions until it passes.
- **pw2d:** Phase B read stays on 11-18 (fetch list from nginx, kept 60 days). The page-one slide is still unread.
- **c2d:** no on-page work. Clicks up 32% on 28 days.
- **Affiliate trigger not met** (c2d ≈ $17). No action.

### Next check (~2026-11-07, with the weekly picks run)
1. Has the bot burst passed (cold brew and keyboards guides back to ~5–30 impressions/day)?
2. c2d clicks per week: back to ≥ 35, or ~27?
3. pw2d product pages on page one per day, without bot queries.
4. Express vs Pro: page one by the ~11-16 gate?

## UPDATE — 2026-11-07 check: the bot queries grew on c2d (87% of this week's impressions, now also on a KitchenAid product page) and ended on pw2d. Under them, c2d's real page-one impressions keep rising (~3× since mid-October) while clicks hold at ~28/week. pw2d product pages are still almost invisible. Wait; no on-page spec. Affiliate estimate c2d ≈ $23/month (trigger not met). The drawer change shows no readable effect: store clickers stay ~4 a week while c2d visitors doubled.

*(Due ~11-07; run 11-07. GSC through 11-04 on both tenants; week 202644 = 4 days, 11-01 → 04.)*

**Pipeline:** 4/4 HEALTHY. GSC 11-04 on both tenants (no lag between them), GA4 11-06. No SEO errors and no
`outbound clicks failed` in the log.

### Bot impressions (GSC API, query level; "bot" = queries matching `review 20\d\d`, every one with 0 clicks)
- **c2d 10-18 → 11-04:** 124 such queries = **14,307 of 17,809** query-attributed impressions (80%). 11-01 → 04 alone:
  8,032 of 9,178 (87%).
- **New target:** `/product/kitchenaid-kcm4212-cold-brew-coffee-maker-4f7c9`: 6,257 impressions 10-25 → 11-04 from one
  query ("kitchenaid cold brew maker review 2026"), position 5.0, 0 clicks. The cold brew guide still takes "hp …" 1,848
  and "lenovo …" 1,157 in four days.
- **A second template** sits on c2d preset pages at lower volume, also 0 clicks: "best silicone / waterproof pour over
  coffee maker", "stroller / bicycle / suitcase vs pour over coffee maker", "best cold brew maker for developers /
  writers / teens". Treat as bot.
- **pw2d: passed.** 469 bot impressions in the 10-25 week → 35 in 11-01 → 04.

### Trajectory (28d)
| Metric (28d) | pw2d 11-02 | **pw2d 11-07** | c2d 11-02 | **c2d 11-07** |
|---|---|---|---|---|
| Pages w/ impressions | 413 | **382** | 408 | **404** |
| Impressions | 6,161 (4,774 without) | **5,443** (≈4,910 without) | 14,606 (9,908 without) | **24,984** (≈10,680 without) |
| Clicks | 11 | **7** | 103 | **108** |
| Weighted pos | 31.9 (34.9) | **30.3** (≈32.6) | 14.5 (16.8) | **10.7** (≈15.0) |
| CTR | 0.18% | **0.13%** (≈0.14%) | 0.71% | **0.43%** (≈1.0%) |

"Without" on 11-02 dropped the two bot-hit guides entirely; on 11-07 it subtracts only the `review 20xx` impressions
(and their positions), so the two are close but not the same method.

### Position buckets, stored table (raw impressions per week; 202644 = 4 days)
| tenant | wk | ≤10 | 11–20 | 21–50 | 50+ | clicks (≤10) |
|---|---|---|---|---|---|---|
| pw2d | 202642 | 189 | 158 | 104 | 71 | 3 (1) |
| pw2d | 202643 | 830 | 369 | 139 | 134 | 1 (1) |
| pw2d | 202644 | 242 | 101 | 149 | 57 | 0 (0) |
| c2d | 202642 | 1,488 | 607 | 263 | 42 | 40 (30) |
| c2d | 202643 | 7,805 | 1,305 | 242 | 57 | 27 (24) |
| c2d | 202644 | 9,542 | 458 | 152 | 17 | 16 (13) |

### Page-one impressions without bot queries (GSC API, query-attributed only, so lower than the table above)
| tenant | wk 10-04 | 10-11 | 10-18 | 10-25 | 11-01 (4 d) |
|---|---|---|---|---|---|
| c2d ≤10 | 434 | 339 | 432 | 987 | **749** (~1,310/wk pace) |
| pw2d ≤10 | 136 | 164 | 71 | 247 | **195** (~340/wk pace) |

- **c2d product pages, page one per day (clean):** 10-18 → 24 ~53/day; 10-25 → 31 ~67/day; 11-01 → 04: 74, 106, 80, 86.
  Real and rising.
- **pw2d product pages, page one per day (clean):** 1–10 a day since 10-18 (Q3 answered: no recovery). Phase B title read
  stays on 11-18.
- **c2d clicks per week:** 40 (10-18), 27 (10-25), 16 in 4 days (~28/wk pace). Q2 answered: ~28, not back to 35. Clean
  page-one impressions tripled while clicks did not move.

### Google clicks → store clicks (28d)
- **c2d: 108 → 21** (11-02: 103 → 21). `/compare/pour-over` 3, Bezzera LUCE S PID 2, then 1 each: Epeios, Timemore C3 ESP,
  Bezzera Matrix DE, BZ10, Alexander Greek mill, Timemore Chestnut Xlite, `/compare/super-automatic`, Mecity,
  `/compare/semi-automatic`, Soma, Hario V60 Fit, Greater Goods, Quick Mill Pippa, `/compare/gooseneck`, RHD, ECM
  Mechanika Max II.
- **pw2d: 7 → 3**, the same three as 11-02 (Keychron K8 HE, Micropack split keyboard, `/compare/gaming-chat-headsets`).

### Estimated affiliate revenue (PostHog, 28d, ×30/28; read from prod)
**Access:** on the owner's home line `eu.posthog.com` resolves to Bezeq's **Bcyber** block page
(`ap-blockpage.prod.bzq.securingsam.com`, "Bezeq protects you with the Bcyber service… the content may be unsafe").
Every DNS server gives that answer, even `dig @1.1.1.1`, and nothing on the Mac does it (no Bezeq app, filter
extension or profile, VPNs off, hosts file clean). It was Bcyber running in the **TP-Link Deco** mesh (192.168.68.1, the
Mac's first hop); the owner hadn't known it was on and turned it off in the Deco app the same day, after which
`eu.posthog.com` resolved to PostHog again and the local read worked. This week's numbers were read from prod, with the
personal key sent over ssh stdin and not saved there (owner approved 11-07).

- **c2d ≈ $23/month** (Whole Latte Love **$20** from 7 clicks on $999–8,500 machines: Dalla Corte Mina $8,500, Matrix DE,
  Sole, Mechanika Max II, LUCE S, BZ10, Pippa. The Mina click alone is ~35% of the total. Amazon **$3** from 14 clicks,
  $20–1,748; the De'Longhi Eletta Explore click is ~70% of the Amazon figure). Up from $17 (11-02).
- **pw2d ≈ $0.4/month** (4 Amazon clicks: Keychron K8 HE $130–140, AULA F99 Pro $76, HyperX Cloud III $70, Micropack $46).
- **Trigger ($50/month for ~a month): not met, 0 of 5 weeks.**

### Drawer change (auto-open off since 10-19 ~11:10 UTC): no readable effect
- Saved funnel `BFrlzHNY` (c2d, test accounts filtered, 1-day window): before 09-21 → 10-19 **128 → 18 (14.1%)**; after
  10-19 → 11-07 **155 → 9 (5.8%)**.
- The rate fell because visitors doubled, not because store clickers fell. By week first seen: visitors 24, 25, 41, 33,
  **51, 55, 58**; store clickers 3, 6, 5, 4, **3, 5, 2**. The new visitors are mostly product-page landers from Google
  (13 → 48 a week), and they don't click through.
- Manual drawer opens: 1 in the 28 days before, **0 in the 19 days after**. The drawer is effectively unused now.
- **Read:** the change neither helped nor clearly hurt; store clicks stay ~4 people a week. The open question is why the
  doubled product-page traffic doesn't click through (the mobile first-screen and product-page-depth items in todo).

### Target preset queries (14d, positions ≤ 50, bot templates removed)
pw2d:

| Query | 10-24 | 11-02 | **11-07** |
|---|---|---|---|
| ergonomic keyboard for programmers / developers (`?preset=programmer`) | 10.0 / 10.0 | 8.4 / 13.6 | **8.4 / 8.0** (13 + 6 impr) |
| rsi keyboard (`?preset=rsi-sufferer`) | 10.7 | 11.3 | **8.8** (4) |
| best (mechanical) keyboard for streamers (`?preset=streamer`) | gone | 11.1 / 9.9 | **11.1 / 9.9** (21 + 7) |
| gaming headset for remote workers (`?preset=remote-worker`) | gone | 12.1 | **11.6** (30) |

The streamer preset also shows for "best piano keyboard for streamers" (119 impressions at 8.0, 0 clicks): wrong intent.

c2d (all 0 clicks): "best pour over coffee maker for beginners" `?preset=beginner` **8.3** (8.3), "best durable pour over
coffee maker" `?preset=traveler` 4.9 (3.1), "semi-automatic espresso for beginners" 6.0 (6.0), "best superautomatic espresso
machines for a busy coffee shop" `?preset=office-hero` 9.1 (new), "best gooseneck kettle" on `?preset=tea-drinker` 27.3.

### `/best/` and `/vs/` pages (14d)
- **`/vs/profitec-go-vs-rancilio-silvia`: 245 impr, 5 clicks, pos 7.1**, holds page one. **Express vs Pro 59 impr at 15.1**
  (11-02: 20.4), climbing, not on page one yet. Gate ~11-16 (≥ 2 of 5 on page one) passes only if Express vs Pro gets
  there; the three Jura pages are unwritten.
- c2d `/best/` (cold brew's 8,450 left out, bot): pour-over 61 / 8.7, semi-automatic 45 / 8.5 (1 click), super-automatic
  66 / 21.3 (1 click), gooseneck 52 / 11.9, grinders 61 / 29.8.
- pw2d `/best/`: mechanical keyboards 851 / 12.8 over 14 days, but 171 at 18.7 for 11-01 → 04 (bot days gone; rebuilt
  11-01, churn expected); ergonomic 58 / 8.8, lavalier 17 / 5.8, podcast mics 8 / 8.8, headsets 3 / 8.3.

### Decisions (2026-11-07)
- **Ambiguous on impressions → wait, no new on-page spec.** Read c2d by clean page-one impressions and clicks; the raw
  totals are mostly bot until the burst ends. The bot queries cost nothing and need no action.
- **c2d:** clean page-one impressions ~3× since mid-October, clicks flat at ~28/week. If that holds for two more weeks,
  CTR on the pages that gained (product pages at positions 5–10) becomes the question, not visibility.
- **pw2d:** product pages nearly invisible on page one; the Phase B read (11-18) is the next decision.
- **Affiliate trigger not met** (c2d ≈ $23, pw2d ≈ $0.4). No action.
- **Drawer:** leave it off; no readable effect. Next lever is product-page click-through, not the drawer.

### Next check (~2026-11-14, with the weekly picks run)
1. c2d bot burst: still on the KitchenAid page and the cold brew guide?
2. c2d clean page-one impressions per week (GSC API) and clicks per week: does the click line start to follow?
3. Express vs Pro on page one by the ~11-16 gate?
4. PostHog (from prod, unless Bcyber lets `eu.posthog.com` through): affiliate estimate; c2d store clickers per week.
5. Phase B read 11-18.

## UPDATE — 2026-11-27 check: pw2d's score-in-title pages are getting clicked: product-page CTR 0.67% → 0.96% while c2d (old title) stays flat, and the gain sits on "… review" queries. It's small (18 clicks in two weeks), so keep the comparison one more check. The comparison-page gate isn't met as written: GO vs Silvia is on page one with 17 clicks in 28 days, but Express vs Pro isn't on page one for its own query, and three of the five pages were never written. The c2d bots moved to two fixed queries on the cold brew guide. Affiliate estimate c2d ≈ $17/month (not met).

*(Due ~11-14; two weekly checks skipped; run 11-27. GSC through 11-24 on both tenants; week 202647 = 3 days, 11-22 → 24.
The US Black Friday week starts inside the last window.)*

**Pipeline:** 4/4 HEALTHY. GSC 11-24 on both tenants (no lag between them), GA4 11-26. No SEO errors and no
`outbound clicks failed` in the log. Prod still runs `6084244`.

### Bot impressions (GSC API, query level)
- **c2d: the "{brand} cold brew maker review 2026" template ended ~11-15** (21,228 the week of 11-08 → 406 for 11-22 → 24).
  **From 11-17, two fixed queries replaced it on the same page**, `/best/cold-brew-makers`: "cold brew maker buying guide"
  and "how to choose a cold brew maker", ~900–1,075 impressions **each, every day**, positions 6.5 / 9.7, 0 clicks.
  That's ~15,200 impressions in 8 days, far beyond either query's real volume: treat as bot. The KitchenAid KCM4212
  product page took 5,991 more template impressions 11-08 → 11-24.
- **Bot share of c2d's query-attributed impressions, 10-30 → 11-24: 63,989 of 70,538 (91%).**
- Persona templates continue on both tenants at low volume, all 0 clicks: c2d "best cold brew maker for parents /
  musicians / new moms", "best pour over coffee maker for short people"; pw2d "best mechanical keyboard for bodybuilders /
  athletes / couples", "cast iron skillet vs mechanical keyboard", "best natural / organic keyboard 2024". Left in the
  clean numbers below (small).
- **pw2d:** 136 `review 20xx` impressions in the window. Passed.

### Trajectory (28d; stored table, 10-30 → 11-24 = 26 days of data)
| Metric (28d) | pw2d 11-07 | **pw2d 11-27** | c2d 11-07 | **c2d 11-27** |
|---|---|---|---|---|
| Pages w/ impressions | 382 | **377** | 404 | **370** |
| Impressions | 5,443 (≈4,910 without) | **4,871** (≈4,735 without) | 24,984 (≈10,680 without) | **77,161** (≈13,170 without) |
| Clicks | 7 | **27** | 108 | **115** |
| Weighted pos | 30.3 (≈32.6) | **17.4** (17.7 clean, query-attributed) | 10.7 (≈15.0) | **8.0** (12.0 clean, query-attributed) |
| CTR | 0.13% | **0.55%** (≈0.57%) | 0.43% (≈1.0%) | **0.15%** (≈0.87%) |

"Without" subtracts the API's bot-attributed impressions (`review 20xx` + the two cold brew queries) from the stored total.

### Position buckets, stored table (raw impressions per week; 202647 = 3 days)
| tenant | wk | ≤10 | 11–20 | 21–50 | 50+ | clicks (≤10) |
|---|---|---|---|---|---|---|
| pw2d | 202644 | 415 | 204 | 195 | 110 | 3 (1) |
| pw2d | 202645 | 535 | 458 | 197 | 114 | 7 (6) |
| pw2d | 202646 | 837 | 592 | 266 | 46 | 7 (7) |
| pw2d | 202647 | 249 | 264 | 108 | 19 | 10 (9) |
| c2d | 202644 | 21,311 | 819 | 227 | 37 | 25 (21) |
| c2d | 202645 | 23,547 | 926 | 232 | 26 | 37 (31) |
| c2d | 202646 | 18,454 | 1,015 | 224 | 16 | 21 (13) |
| c2d | 202647 | 6,667 | 467 | 88 | 1 | 23 (18) |

### Page-one impressions without bot queries (GSC API, query-attributed; [product / best / compare / vs])
| tenant | wk 10-18 | 10-25 | 11-01 | 11-08 | 11-15 | 11-22 (3 d) |
|---|---|---|---|---|---|---|
| c2d ≤10 | 432 | 987 | 1,191 | 1,108 | 1,031 [553/196/159/123] | **391** (~910/wk pace) |
| pw2d ≤10 | 71 | 247 | 305 | 348 | 540 [193/166/181/0] | **170** (~400/wk pace) |

- **c2d:** clean page-one impressions flattened at ~1,000–1,200 a week from 10-25 (11-07's "~3×" stopped there). Product
  pages hold ~550–600 a week.
- **pw2d:** clean page-one impressions doubled since early November, and product pages ~4× (46 → 193).
- **Clicks per week, page level** (all queries): c2d 40, 27, 25, 37, 21, then **23 in 3 days**; pw2d 3, 1, 3, 7, 7, then
  **10 in 3 days**, all on product pages. The last three days are the start of Black Friday week on both tenants.

### Spec 042 Phase B read — pw2d score titles (`{name} Review: {score}/10 — {category}` since 10-28)
Product pages only, stored table; Googlebot fetches from nginx (UA Googlebot, 66.249.x, 200, `/product/`). c2d keeps the old
title as the comparison. The KitchenAid KCM4212 page is left out of c2d (bot).

| tenant | group | pages | base 09-06 → 10-12 impr / clicks / CTR | post 11-11 → 11-24 impr / clicks / CTR |
|---|---|---|---|---|
| pw2d | all | 516 | 2,526 / 17 / **0.67%** | 1,869 / 18 / **0.96%** |
| pw2d | re-fetched 10-29 → 11-10 | 223 | 1,169 / 10 / 0.86% | 1,117 / 12 / 1.07% |
| pw2d | not re-fetched since 10-29 | 183 | 791 / 4 / 0.51% | 435 / 4 / 0.92% |
| c2d | all | 439 | 6,873 / 61 / **0.89%** | 4,776 / 41 / **0.86%** |

- **Per week:** pw2d product impressions 477 → 935 and clicks 3.2 → 9; c2d impressions 1,297 → 2,388 and clicks 11.5 → 20.5.
  Both tenants gained impressions (Google-side or seasonal); **only pw2d gained CTR.**
- **By query (GSC API):** pw2d product-page queries containing "review" (bot template excluded) went **1.23% → 3.62%**
  (81 → 138 impressions, 1 → 5 clicks); other queries 0.62% → 0.78%. On c2d, review queries went 4.63% → 1.91% and other
  queries 1.09% → 0.85%. The new title leads with "Review", and that is where the clicks came from ("monster mission
  300 review" at 3.7, "redragon k668 review", "corsair hs35 v3 review").
- **Not clean:** pages nginx shows no re-fetch for also rose (4 → 4 clicks, on fewer impressions), so part of the gain
  isn't the title. Coverage: 411 of 817 live pw2d product pages re-fetched since 10-29 (c2d 233 of 478).
- **Low scores in the title** ("4.9/10"): unreadable at this volume.
- **Read:** positive, no sign of harm, on 18 clicks. Keep pw2d on `review_score`; keep c2d as the comparison for one
  more check, then decide whether c2d switches.

### Comparison (`/vs/`) pages — Spec 043 6-week gate (due ~11-16)
- **GO vs Silvia: passes.** 28 days 927 impressions, **17 clicks**, position 7.3. Its pair queries are on page one in both
  orders ("profitec go vs rancilio silvia" 6.8, 2 clicks; "rancilio silvia vs profitec go" 7.8, 2 clicks). That's ~15% of
  c2d's Google clicks for the period.
- **Express vs Pro: fails on its pair query.** Page average 10.0 (14 days, 144 impressions, 0 clicks) comes from long-tail
  queries; "breville barista express vs pro" sits at 30.8, "… vs barista pro" at 11.7, "pro vs express" at 22.9. The
  page also carries a wrong price gap (STALE since the 11-08 sweep).
- **Gate as written (≥ 2 of 5 on page one): not met, because only 2 of 5 were written** (the three Jura pairs were never
  drafted). One of two works well; that's not enough to expand to pw2d.

### Google clicks → store clicks (28d)
- **c2d: 115 → 15** (11-07: 108 → 21). One each: Greater Goods kettle, Philips 4300 LatteGo, Gaggia Naviglio Milk, Chidori,
  Lelit Anna, OXO Brew grinder, ECM Estetika, Cocinare Artisan, RHD kettle, Timemore C3 ESP, `/best/gooseneck`,
  `/compare/manual-grinders`, `/compare/semi-automatic`, `/vs/profitec-go-vs-rancilio-silvia`, `/compare/gooseneck`.
- **pw2d: 27 → 8** (11-07: 7 → 3). All product pages: three Redragon keyboards, AULA F99, Logitech Wave Keys, Monster
  Mission 300, HyperX Cloud Stinger Core, Razer Kraken V3 X.

### Estimated affiliate revenue (PostHog, 28d, ×30/28; read locally, `eu.posthog.com` resolves again)
- **c2d ≈ $17/month** (11-07: $23). Whole Latte Love **$9** (Dalla Corte Mina $8,500 alone ≈ $8, Gaggia Naviglio $549);
  Clive Coffee **$6** (ECM Estetika $4,849, Profitec GO $1,199); Amazon **$2** from 11 clicks, $33–499.
- **pw2d ≈ $0.4/month** (5 Amazon clicks, $45–76: AULA F99 Pro, Logitech Wave Keys, two Razer Kraken, HyperX Stinger).
- **Trigger ($50/month for ~a month): not met, 0 of 6 checks.**
- **c2d store clickers per week** (PostHog, not internal-filtered): 3, 5, 2, 2, 3, **7** (11-22 week, 6 days); visitors 53,
  56, 64, 78, 110, 95.

### Target preset queries (14d, positions ≤ 50, bot templates removed; all 0 clicks)
- pw2d: "best keyboard for streamers" `?preset=streamer` **10.1** (41); "best mechanical keyboard for streamers" 9.6 on
  streamer, 8.8 on pro-gamer; "best mechanical keyboard for gaming" `?preset=pro-gamer` 23.1 (64). The ergonomic
  programmer / RSI and headset remote-worker queries fell out of the top 14 (too few impressions to read).
- c2d: "best lightweight pour over coffee maker" `?preset=traveler` **5.7** (39), "semi-automatic espresso for beginners"
  6.5 (11-07: 6.0), "best foldable pour over coffee maker" 8.1, "best pour over coffee maker for beginners" 4.6 (11-07: 8.3).

### `/best/` pages (14d, page level)
- c2d (cold brew's 30,666 left out, bot): grinders 136 / 17.5 (1 click), gooseneck 67 / 12.1 (**4 clicks**), super-automatic
  65 / 14.0, pour-over 61 / 9.5 (2 clicks), semi-automatic 23 / 7.3.
- pw2d: mechanical keyboards 386 / 12.1, ergonomic 76 / 9.6, lavalier 13 / 8.0, headsets 9 / 7.9 (1 click), podcast mics 8 / 11.2.

### Decisions (2026-11-27)
- **Score titles (pw2d): keep.** CTR up where c2d's isn't, and the gain sits on review queries. **Decide c2d's switch at
  the next check** with three weeks of post data; switch it if pw2d stays ≥ ~0.9% while c2d stays flat.
- **Comparison pages: don't expand to pw2d yet.** Finish the pilot first: fix the Express vs Pro price text, write the
  three Jura pairs, and re-gate 6 weeks after they go live. GO vs Silvia shows the format can win clicks.
- **c2d visibility: plateaued, not falling.** No on-page spec. Bots cost nothing; no action.
- **Affiliate trigger not met** (c2d ≈ $17, pw2d ≈ $0.4).

### Next check (~2026-12-04, with the weekly picks run)
1. Phase B: pw2d vs c2d product-page CTR 11-11 → 12-01 → decide c2d's title.
2. Black Friday week: did c2d store clickers (7) and clicks hold, or was it seasonal?
3. c2d bot: are the two cold brew queries still ~2,000 a day?
4. Express vs Pro after its price patch: does the pair query move?
