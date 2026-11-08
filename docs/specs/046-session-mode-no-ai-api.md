# Spec 046 — Session mode for the import pipeline (scoring + listing matching in Claude)

**Status:** approved for build (2026-11-08). The owner said: "let's not change search - i'll top up gemini for it.
But matching with claude".

## Goal

The owner runs the extension with a Claude Code session always open and wants the import pipeline's AI work done
in that session rather than by a metered API. Add a switch, `AI_IMPORT_PIPELINE=session`. With it on, the server
makes **no AI calls for imports**: scoring, listing matching (duplicate check) and feature re-scoring all move into
the in-session scoring pass (Spec 039, `docs/ops/bouncer-session.md`).

**Stays on Gemini (owner tops it up):** site search on Enter, the compare chat, and the Filament admin buttons and
content commands. Guides and VS pages are already written in-session (memory `claude-vs-pipeline-division`).

Matching runs *inside* finalize-after-scoring, so it can't move on its own. The scoring job would still call
`matchProduct()`. Scoring and matching therefore move together.

## Why matching needs work

`apply-evaluations` → `FinalizeProductEvaluation::execute()` → `AiService::matchProduct($product->name, $eval->brand(), …)`
calls Gemini for any product whose brand already has live products and no cached decision. So the in-session
path is not independent of Gemini today: on 11-08 (Gemini 402) those products would become `error` rows.
Ingestion (`OfferIngestionService`) also calls `matchProduct()`, but there a failure already falls back to
"new product".

Batch-imported products have **no brand until scored**, and the evaluation decides the brand. So the export can't
compute candidates from a stored brand. It offers candidates per brand it finds in the title, and the apply step
validates against the authoritative list for the evaluated brand.

## Design

1. **Switch:** `config('services.ai.import_pipeline')`, from env `AI_IMPORT_PIPELINE`, `gemini` (default) | `session`.
2. **`AiService::matchCandidates(string $brand, string $tenantId, ?int $excludeProductId): Collection`:** extracted
   unchanged from `matchProduct()` step 2 (same tenant, fuzzy brand via `normalizeBrandForComparison`, `status`
   null, not ignored, excluding self; `id`, `name`). `matchProduct()` uses it, so there is one definition.
3. **`matchProduct()` in session mode:** step 1 (cached decision) and the no-candidates negative decision are
   unchanged. On a cache miss **with** candidates, it returns `null` with **no HTTP call and no decision written**.
   Ingestion then creates a pending product, as it does today when AI fails. The pending product is scored and
   deduplicated in the session.
4. **Jobs:** `ProcessPendingProduct::handle()` and `RescanProductFeatures::handle()` return at the top in session
   mode. The product stays `pending_ai` (rescan: the product keeps its state, and the session re-scores it via
   `--ids`). Dispatch sites are untouched, so queued jobs drain harmlessly. The Filament "Retry Failed" action shows
   a notice in session mode instead of dispatching.
5. **Export (`pw2d:products:export-pending`):**
   - New option `--ids=1,2,3`: exports exactly those products of the tenant, any status.
   - Per product, add `original_title`: the product's current `name`, the exact string finalize passes to
     `matchProduct()` and so the cache key `scraped_raw_name`.
   - Per product, add `match_candidates: {"<Brand>": [{id, name}, …]}`: for each tenant brand whose normalized name
     appears in the title as a whole word, from `matchCandidates(brand, tenant, product id)`. Empty brands are
     omitted.
   - Add the matching rules to `rules`: today's `matchProduct()` prompt rules, moved into a shared constant both use.
6. **Evaluation contract:** each scored product may carry `"match": <product id> | null`. The same subagent that
   scores it decides it; there are no extra subagents. Ignored products carry no `match`.
7. **`apply-evaluations`:** for each scored product it computes `matchCandidates($eval->brand(), tenant, id)`.
   - If candidates exist and `match` is **absent**: error row ("needs a match decision: re-export"). This also covers
     a brand that wasn't found in the title.
   - If `match` is an id **not** in those candidates: error row.
   - Otherwise, inside the per-product transaction and before `finalize->execute()`, it writes the
     `AiMatchingDecision` (`tenant_id`, `scraped_raw_name` = product name, `is_match`, `existing_product_id`) with
     `updateOrCreate` on (tenant, scraped_raw_name). Finalize's `matchProduct()` then hits the cache and the
     existing merge code runs unchanged.
   - `--dry-run` runs the same validation and reports "would merge into #id" or "would score as new" instead of
     today's "duplicate check requires a live run".
   - In gemini mode a `match` key is honoured the same way (it pre-seeds the cache); an absent one keeps today's
     behaviour.

## Testing (Pest, `RefreshDatabase`, factories; `Http::fake()` + `Http::assertNothingSent()` for "no AI call")

- `matchProduct()` in session mode:
  - a cache miss with candidates makes no HTTP call, returns null and writes no decision;
  - a cache hit, and the no-candidates case, behave as today;
  - gemini mode is unchanged.
- `matchCandidates()` returns exactly what step 2 returned (fuzzy brand, excludes self, ignored and status-not-null).
- In session mode, both jobs exit early (no HTTP, the product stays `pending_ai`); in gemini mode they run as today.
- Export:
  - `original_title` equals the name;
  - `match_candidates` is keyed by brand found in the title, excludes self and is omitted when empty;
  - `--ids` exports exactly those products.
- `apply-evaluations`:
  - a valid `match` writes the decision and merges the offers into the target (the stub is deleted);
  - `match: null` scores as new and writes a negative decision;
  - an id outside the candidates is an error;
  - a missing `match` with candidates is an error;
  - dry-run reports the predicted merge;
  - no HTTP in session mode throughout.
- The existing suite passes.

## Rollout

1. Build and run `php artisan test` (the architect verifies).
2. Deploy via `/deploy` on the owner's go. The default `gemini` keeps behaviour unchanged.
3. **Gate (Spec 039 §6):** a second blind calibration on a different category than lavalier (e.g. semi-automatic, `--status=processed --limit=50`, ~150k subscription tokens) must pass the overflow gate. Only then:
4. Set `AI_IMPORT_PIPELINE=session` in prod `.env`, then `php artisan config:cache`.
5. `docs/ops/bouncer-session.md` updated 11-08: matching is part of the same pass, the subagent brief adds
   `match_candidates` and the match rules, and the "jobs = 0" check stays.
6. The first import after go-live is the trial: read every accepted title and every merge.

Multi-tenant: candidates and decisions are already per tenant, and `--ids` is scoped to the tenant argument.
No new tables and no migration.
