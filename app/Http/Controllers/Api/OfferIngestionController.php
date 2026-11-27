<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\BuildWeeklyRescanList;
use App\Http\Controllers\Controller;
use App\Models\ProductOffer;
use App\Services\OfferIngestionService;
use App\Support\ListingHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class OfferIngestionController extends Controller
{
    public function ingest(Request $request, OfferIngestionService $service): JsonResponse
    {
        // Sec M1 (2026-08-16 audit): normalize to a list BEFORE validating — the
        // L2 fix bounded array ELEMENT count, but `listing_flags.*` validates
        // VALUES, not KEYS, so an associative payload `{"<huge string>":"high_price"}`
        // still passed every rule and persisted the attacker-chosen key verbatim
        // via the `array` cast round-trip. array_values() strips any non-list keys
        // before the array/max/distinct/in rules ever see them.
        if (is_array($flags = $request->input('listing_flags'))) {
            $request->merge(['listing_flags' => array_values($flags)]);
        }

        $validated = $request->validate([
            'url'                 => 'required|url|max:2000',
            // Security H1 (2026-08-16 audit): store_slug flows unvalidated into
            // Str::title() -> Store.name -> JSON-LD offers.seller.name. A strict
            // slug format closes the injection at the SOURCE (paired with the
            // JSON_HEX_TAG encoding fix at the render sink — see SeoSchema::
            // encodeSchemasForScriptTag()).
            'store_slug'          => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'raw_title'           => 'required|string|min:3|max:500',
            'brand'               => 'nullable|string|max:100',
            'scraped_price'       => 'nullable|numeric|min:0',
            'image_url'           => 'nullable|url|max:2000',
            'stock_status'        => 'nullable|string|max:50',
            'category_id'         => ['required', Rule::exists('categories', 'id')->where('tenant_id', tenant('id'))],
            // Spec 033: offer_id targets the exact row being rescanned instead of
            // re-resolving by (store_id, url), which silently collapses cross-category
            // duplicates onto the lowest-id row. The tenant_id clause here is a
            // SECURITY boundary, not a convenience — offer_id is client-supplied under
            // the shared, non-rotating extension token, so without it a bare integer id
            // becomes a trivially enumerable cross-tenant write primitive (strictly
            // worse than the URL path it targets, which at least requires knowing a
            // real URL). Required even though ProductOffer carries BelongsToTenant —
            // this controller runs outside domain tenancy middleware (CLAUDE.md).
            'offer_id'            => ['nullable', 'integer', Rule::exists('product_offers', 'id')->where('tenant_id', tenant('id'))],
            'rating'              => 'nullable|numeric|min:0|max:5',
            'reviews_count'       => 'nullable|integer|min:0',
            'condition'           => ['nullable', Rule::in(ListingHealth::CONDITIONS)],
            // Security L2 / Sec M1: bound the array so a repeated-element payload
            // can't bloat the listing_flags JSON column / later in_array() scans,
            // and require a genuine list (belt-and-braces on top of the
            // array_values() normalization above).
            'listing_flags'       => ['nullable', 'array', 'max:5', function ($attribute, $value, $fail) {
                if (!array_is_list($value)) {
                    $fail('The :attribute must be a list of flag strings.');
                }
            }],
            'listing_flags.*'     => ['distinct', 'string', Rule::in(ListingHealth::RECOGNIZED_FLAGS)],
        ]);

        $result = $service->processIncomingOffer($validated);

        return response()->json([
            'success' => true,
            ...$result,
        ]);
    }

    /**
     * Spec 029 §A3 / Spec 031 — the extension's rescan work-list.
     *
     * `scope=category` (default, today's behaviour unchanged): this tenant's
     * non-ignored, fully-processed products in a `category_id`, oldest
     * health_checked_at/updated_at first (never-DOM-checked offers are
     * prioritized via the updated_at fallback).
     *
     * `scope=picks`: the weekly run — see {@see BuildWeeklyRescanList} (picks on
     * any landing page, comparison-page products, and products whose own page got
     * a click in the last 28 days; any status, any category). `category_id` is accepted but deliberately IGNORED in
     * this mode (not validated, not used to filter) — see docs/questions.md:
     * a stale/leftover client-side category_id must never silently narrow a
     * picks sweep.
     */
    public function rescanList(Request $request, BuildWeeklyRescanList $weeklyList): JsonResponse
    {
        $scope = $request->input('scope', 'category');

        $rules = ['scope' => ['nullable', Rule::in(['category', 'picks'])]];

        if ($scope !== 'picks') {
            $rules['category_id'] = ['required', Rule::exists('categories', 'id')->where('tenant_id', tenant('id'))];
        }

        $validated = $request->validate($rules);

        $offers = $scope === 'picks'
            ? $weeklyList->handle(tenant('id'))
            : $this->categoryScopeOffers((int) $validated['category_id']);

        return response()->json(['success' => true, 'offers' => $offers]);
    }

    private function categoryScopeOffers(int $categoryId): Collection
    {
        return ProductOffer::query()
            ->whereHas('product', fn ($q) => $q
                ->where('category_id', $categoryId)
                ->where('is_ignored', false)
                ->whereNull('status'))
            ->orderByRaw('COALESCE(health_checked_at, updated_at) asc')
            // Security L3: hygiene cap — bounded in practice by category size (today
            // ~hundreds), but the extension walks sequentially anyway and can simply
            // re-request as health_checked_at advances, so this never loses coverage.
            ->limit(500)
            ->get(['id', 'product_id', 'url', 'health_checked_at'])
            ->map(fn (ProductOffer $offer) => [
                'offer_id'        => $offer->id,
                'product_id'      => $offer->product_id,
                'url'             => $offer->url,
                'asin'            => basename((string) parse_url($offer->url, PHP_URL_PATH)),
                'last_scanned_at' => $offer->health_checked_at,
            ]);
    }
}
