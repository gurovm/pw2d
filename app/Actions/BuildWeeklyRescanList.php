<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\LandingPage;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\SeoMetric;
use App\Models\VsPage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Spec 031 (T4) — builds the work-list behind `GET /api/extension/rescan-list?scope=picks`.
 *
 * The product set, each product once, in priority order:
 *  1. picks on any of the tenant's landing pages (any status), slug = the guide's slug;
 *  2. products of the tenant's comparison pages (any status), slug = "vs/{slug}";
 *  3. products whose own page got a GSC click or GA4 outbound click in the last
 *     28 days (live pages only, top 150 by clicks), slug = null.
 * The rows are every offer (every store) of that union, in the same shape, order
 * and 500-row cap the endpoint always had.
 *
 * Runs outside domain tenancy middleware and `seo_metrics` has no tenant trait,
 * so every query filters `tenant_id` explicitly.
 */
final class BuildWeeklyRescanList
{
    private const CLICK_WINDOW_DAYS = 28;
    private const CLICKED_PRODUCT_CAP = 150;

    /**
     * @param  string|null  $tenantId  `tenant('id')`; null only when no tenancy is initialized (single-tenant/test setups)
     * @return Collection<int, array<string, mixed>> extension rows (offer_id, product_id, category_id, url, asin, last_scanned_at, landing_page_slug)
     */
    public function handle(?string $tenantId): Collection
    {
        $picks   = $this->pickProductSlugs($tenantId);
        $vs      = $this->vsPageProductSlugs($tenantId);
        $clicked = $this->clickedProductIds($tenantId);

        // `+` keeps the left side on key collisions, which gives the priority order.
        $slugsByProductId = $picks + $vs + $clicked->mapWithKeys(fn (int $id) => [$id => null])->all();

        if ($slugsByProductId === []) {
            return collect();
        }

        $group = fn (int $productId): int => match (true) {
            isset($picks[$productId]) => 0,
            isset($vs[$productId])    => 1,
            default                   => 2,
        };

        // Group first, stalest first within a group, THEN cap: over 500 rows the
        // clicked products drop out before comparison products and picks do.
        return ProductOffer::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('product_id', array_keys($slugsByProductId))
            ->with('product:id,category_id')
            ->get(['id', 'product_id', 'url', 'health_checked_at', 'updated_at'])
            ->sortBy([
                fn (ProductOffer $a, ProductOffer $b) => $group($a->product_id) <=> $group($b->product_id),
                fn (ProductOffer $a, ProductOffer $b) => Carbon::parse($a->health_checked_at ?? $a->updated_at)->getTimestamp()
                    <=> Carbon::parse($b->health_checked_at ?? $b->updated_at)->getTimestamp(),
                fn (ProductOffer $a, ProductOffer $b) => $a->id <=> $b->id,
            ])
            ->take(500)
            ->values()
            ->map(fn (ProductOffer $offer) => [
                'offer_id'          => $offer->id,
                'product_id'        => $offer->product_id,
                // The product's own category: ingest-offer requires it and a weekly run spans every category.
                'category_id'       => $offer->product?->category_id,
                'url'               => $offer->url,
                'asin'              => basename((string) parse_url($offer->url, PHP_URL_PATH)),
                'last_scanned_at'   => $offer->health_checked_at,
                'landing_page_slug' => $slugsByProductId[$offer->product_id] ?? null,
            ]);
    }

    /**
     * Every distinct pick product_id across the tenant's landing pages (any
     * status) mapped to one deterministic slug: first page by slug ASC wins.
     *
     * Filtered in PHP over the tenant's own bounded landing-page set — NEVER a
     * `LIKE` against the `picks` JSON column. MySQL normalises a native `json`
     * column to a space-padded string on cast to text, so a space-free LIKE
     * pattern silently never matches in production even though it passes on
     * sqlite (Spec 030 §B1).
     *
     * @return array<int, string>
     */
    private function pickProductSlugs(?string $tenantId): array
    {
        $slugsByProductId = [];

        LandingPage::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('slug')
            ->get(['slug', 'picks'])
            ->each(function (LandingPage $page) use (&$slugsByProductId): void {
                foreach ($page->picks ?? [] as $pick) {
                    $productId = (int) ($pick['product_id'] ?? 0);

                    if ($productId > 0 && !isset($slugsByProductId[$productId])) {
                        $slugsByProductId[$productId] = $page->slug;
                    }
                }
            });

        return $slugsByProductId;
    }

    /**
     * Both products of every comparison page (any status — a draft is about to
     * be published) mapped to "vs/{slug}", first page by slug ASC winning.
     *
     * @return array<int, string>
     */
    private function vsPageProductSlugs(?string $tenantId): array
    {
        $slugsByProductId = [];

        VsPage::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('slug')
            ->get(['slug', 'product_a_id', 'product_b_id'])
            ->each(function (VsPage $page) use (&$slugsByProductId): void {
                foreach ([$page->product_a_id, $page->product_b_id] as $productId) {
                    if ($productId && !isset($slugsByProductId[$productId])) {
                        $slugsByProductId[$productId] = "vs/{$page->slug}";
                    }
                }
            });

        return $slugsByProductId;
    }

    /**
     * Live products whose own page got a click in the window, most clicks first,
     * capped. GSC stores full URLs and GA4 bare paths, so the slug is taken from
     * the URL path and clicks are summed per slug in PHP. Clicks, not
     * impressions: bot query bursts bring impressions with 0 clicks.
     *
     * @return Collection<int, int> product ids
     */
    private function clickedProductIds(?string $tenantId): Collection
    {
        $clicksBySlug = [];

        SeoMetric::query()
            ->where('tenant_id', $tenantId)
            ->where('metric_date', '>=', now()->subDays(self::CLICK_WINDOW_DAYS)->toDateString())
            ->where('url', 'like', '%/product/%')
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('source', 'gsc')->where('gsc_clicks', '>', 0))
                ->orWhere(fn ($q) => $q->where('source', 'ga4')->where('ga4_outbound_clicks', '>', 0)))
            ->selectRaw('url, SUM(CASE WHEN source = ? THEN gsc_clicks ELSE ga4_outbound_clicks END) AS clicks', ['gsc'])
            ->groupBy('url')
            ->get()
            ->each(function (SeoMetric $row) use (&$clicksBySlug): void {
                // Only `/product/{slug}` paths; lowercased because products.slug is a
                // case-insensitive column on MySQL and the URL keeps the visited case.
                $path = (string) parse_url($row->url, PHP_URL_PATH);
                $slug = preg_match('#^/product/([^/]+)/?$#', $path, $m) ? strtolower(rawurldecode($m[1])) : '';

                if ($slug !== '') {
                    $clicksBySlug[$slug] = ($clicksBySlug[$slug] ?? 0) + (int) $row->clicks;
                }
            });

        if ($clicksBySlug === []) {
            return collect();
        }

        // PHP array keys of numeric-looking slugs become ints; cast back for the query.
        $liveIdsBySlug = Product::query()
            ->where('tenant_id', $tenantId)
            ->where('is_ignored', false)
            ->whereNotNull('category_id')
            ->whereIn('slug', array_map('strval', array_keys($clicksBySlug)))
            ->pluck('id', 'slug');

        return $liveIdsBySlug
            ->keys()
            ->sortBy([
                fn ($a, $b) => ($clicksBySlug[strtolower((string) $b)] ?? 0) <=> ($clicksBySlug[strtolower((string) $a)] ?? 0),
                fn ($a, $b) => (string) $a <=> (string) $b,
            ])
            ->take(self::CLICKED_PRODUCT_CAP)
            ->map(fn ($slug) => (int) $liveIdsBySlug[$slug])
            ->values();
    }
}
