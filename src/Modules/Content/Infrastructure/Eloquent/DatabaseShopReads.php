<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Content\Application\Documents\DocumentWriter;
use Modules\Content\Application\Moments;
use Modules\Content\Application\Query\Shop\ShopReads;
use Modules\Content\Domain\Model\PolicyKind;
use Modules\Platform\Public\Contracts\PlatformApi;
use stdClass;

/**
 * `ShopReads` in SQL (content.md §1.4, §1.5): what the shop's cached Content is made from, read only on a cold cache.
 * Every image is given as its sizes' addresses (`mediaUrlsOf`, one read for all), empty until they are ready; the
 * original is never served (handoff §5.5).
 */
final readonly class DatabaseShopReads implements ShopReads
{
    public function __construct(
        private ConnectionInterface $db,
        private PlatformApi $platform,
    ) {}

    public function frame(string $storeId): array
    {
        $storeId = strtolower($storeId);
        $now = Rows::at(Moments::now());
        $bar = $this->db->table('content.bars')->where('store_id', $storeId)->where('is_on', true)->first(['text_ar', 'text_en', 'link', 'starts_at', 'ends_at']);
        $footer = $this->db->table('content.footers')->where('store_id', $storeId)
            ->first(['about_ar', 'about_en', 'phone', 'email', 'address_ar', 'address_en', 'copyright_ar', 'copyright_en', 'columns']);
        // Which of Content's own lists would answer 404 or nothing (flags-2026-11.md S1.4, F4): the footer hides its links
        // to them. With the cached copy, so no page asks; publishing, unpublishing or deleting forgets the copy.
        $published = $this->db->table('content.projects')->selectRaw("'projects' AS list")->where('store_id', $storeId)->where('status', 'PUBLISHED')->limit(1)
            ->unionAll($this->db->table('content.blog_posts')->selectRaw("'posts'")->where('store_id', $storeId)->where('status', 'PUBLISHED')->limit(1))
            ->unionAll($this->db->table('content.partners')->selectRaw("'partners'")->where('store_id', $storeId)->where('status', 'PUBLISHED')->limit(1))
            ->pluck('list')->all();
        // The SEO defaults (§1.14) Content's own pages name in their heads (H1-H7), kept with the frame.
        $seo = $this->db->table('content.seo_defaults')->where('store_id', $storeId)
            ->first(['site_name_ar', 'site_name_en', 'title_pattern_ar', 'title_pattern_en', 'description_ar', 'description_en', 'share_media_id']);

        /** @var list<stdClass> $popups */
        $popups = $this->db->table('content.popups')
            ->where('store_id', $storeId)->where('is_scheduled', true)
            ->where(static fn (Builder $open) => $open->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->orderBy('starts_at')->orderBy('id')
            ->get(['id', 'title_ar', 'title_en', 'text_ar', 'text_en', 'button_ar', 'button_en', 'link', 'delay_seconds', 'media_id', 'starts_at', 'ends_at'])->all();
        // The store's themes scheduled and not ended, by its own moments (content.md §1.8): one is live at a time, the
        // clock decides which (§1.5).
        /** @var list<stdClass> $themes */
        $themes = $this->db->table('content.themes as t')->join('content.theme_stores as s', 's.theme_id', '=', 't.id')
            ->where('s.store_id', $storeId)->where('t.is_scheduled', true)->where('s.ends_at', '>', $now)
            ->orderBy('s.starts_at')->orderBy('t.id')
            ->get(['t.id', 't.slug', 's.starts_at', 's.ends_at'])->all();
        // Smart bars (§1.9): a category's by its own optional dates, a campaign's **while its run is live** - the job's
        // going live, End and a moved end replace this copy - until the run's end; newest first, as the nearest-first rule
        // reads them.
        /** @var list<stdClass> $smartBars */
        $smartBars = $this->db->table('content.smart_bars as b')->leftJoin('content.campaign_runs as r', 'r.id', '=', 'b.run_id')
            ->select(['b.id', 'b.scope', 'b.category_id', 'b.message_ar', 'b.message_en', 'b.link'])
            ->selectRaw("CASE WHEN b.scope = 'CAMPAIGN' THEN r.starts_at ELSE b.starts_at END AS starts_at")
            ->selectRaw("CASE WHEN b.scope = 'CAMPAIGN' THEN r.ends_at ELSE b.ends_at END AS ends_at")
            ->where('b.store_id', $storeId)
            ->where(static fn (Builder $shown) => $shown
                ->where(static fn (Builder $category) => $category->where('b.scope', 'CATEGORY')
                    ->where(static fn (Builder $open) => $open->whereNull('b.ends_at')->orWhere('b.ends_at', '>', $now)))
                ->orWhere(static fn (Builder $campaign) => $campaign->where('b.scope', 'CAMPAIGN')->where('r.state', 'LIVE')->where('r.ends_at', '>', $now)))
            ->orderByDesc('b.created_at')->orderByDesc('b.id')
            ->get()->all();

        // Listing banners (§1.6): one category's (and those below it) or every list's, in order.
        /** @var list<stdClass> $listings */
        /** @var list<stdClass> $listings */
        $listings = $this->shownBanners($storeId, 'LISTING', $now)->get(['id', 'category_id', 'link', 'alt_ar', 'alt_en', 'starts_at', 'ends_at'])->all();
        $listingImages = $this->bannerImages($listings);

        $urls = $this->urls([
            ...array_map(static fn (stdClass $popup): ?string => Rows::text($popup->media_id), $popups),
            ...array_map(static fn (stdClass $image): string => (string) $image->media_id, $listingImages),
            $seo instanceof stdClass ? Rows::text($seo->share_media_id) : null,
        ]);

        $bannerImages = [];

        foreach ($listingImages as $image) {
            $bannerImages[(string) $image->banner_id]["{$image->kind}:{$image->locale}"] = $urls[(string) $image->media_id] ?? [];
        }

        return [
            'themes' => $this->themes($themes),
            'smartBars' => array_map(static fn (stdClass $bar): array => [
                'id' => (string) $bar->id,
                'categoryId' => Rows::text($bar->category_id),
                'message_ar' => (string) $bar->message_ar,
                'message_en' => (string) $bar->message_en,
                'link' => Rows::text($bar->link),
                'starts' => self::iso($bar->starts_at),
                'ends' => self::iso($bar->ends_at),
            ], $smartBars),
            'listings' => array_map(static fn (stdClass $banner): array => [
                'id' => (string) $banner->id,
                'categoryId' => Rows::text($banner->category_id),
                'link' => Rows::text($banner->link),
                'alt_ar' => Rows::text($banner->alt_ar),
                'alt_en' => Rows::text($banner->alt_en),
                'images' => $bannerImages[(string) $banner->id] ?? [],
                'starts' => self::iso($banner->starts_at),
                'ends' => self::iso($banner->ends_at),
            ], $listings),
            'bar' => $bar instanceof stdClass ? ['text_ar' => (string) $bar->text_ar, 'text_en' => (string) $bar->text_en, 'link' => Rows::text($bar->link), 'starts' => self::iso($bar->starts_at), 'ends' => self::iso($bar->ends_at)] : null,
            'footer' => $footer instanceof stdClass ? [
                ...array_map(Rows::text(...), (array) $footer),
                'columns' => Rows::decode($footer->columns),
                'empty' => [...(in_array('projects', $published, true) ? [] : ['/projects']), ...(in_array('posts', $published, true) ? [] : ['/blog']), ...(in_array('partners', $published, true) ? [] : ['/partners'])],
            ] : null,
            'seo' => $seo instanceof stdClass ? [...array_map(Rows::text(...), array_diff_key((array) $seo, ['share_media_id' => true])), 'image' => $urls[(string) $seo->share_media_id] ?? []] : null,
            'popups' => array_map(static fn (stdClass $popup): array => [
                'id' => (string) $popup->id,
                'title_ar' => (string) $popup->title_ar,
                'title_en' => Rows::text($popup->title_en),
                'text_ar' => (string) $popup->text_ar,
                'text_en' => Rows::text($popup->text_en),
                'button_ar' => Rows::text($popup->button_ar),
                'button_en' => Rows::text($popup->button_en),
                'link' => Rows::text($popup->link),
                'delay_seconds' => (int) $popup->delay_seconds,
                'image' => $urls[(string) $popup->media_id] ?? [],
                'starts' => self::iso($popup->starts_at),
                'ends' => self::iso($popup->ends_at),
            ], $popups),
            // The footer's bottom line links the store's published policies (flags-2026-11.md S3.5, F19): kept with the
            // frame, so a warm page reads nothing more; publishing, a save or unpublishing a policy forgets the copy.
            'policies' => $this->policies($storeId),
        ];
    }

    public function policies(string $storeId): array
    {
        /** @var list<stdClass> $rows */
        $rows = $this->db->table('content.policies as p')
            ->join('content.policy_stores as s', static fn (JoinClause $store) => $store->on('s.policy_id', '=', 'p.id')->where('s.store_id', strtolower($storeId)))
            ->join('content.policy_versions as v', static fn (JoinClause $version) => $version->on('v.policy_id', '=', 'p.id')->on('v.number', '=', 'p.text_version'))
            ->join('content.policy_translations as ar', static fn (JoinClause $text) => $text->on('ar.policy_id', '=', 'p.id')->where('ar.locale', 'ar'))
            ->leftJoin('content.policy_translations as en', static fn (JoinClause $text) => $text->on('en.policy_id', '=', 'p.id')->where('en.locale', 'en'))
            ->where('p.status', 'PUBLISHED')
            ->orderBy('p.id')
            ->get(['p.id', 'p.kind', 'p.text_version', 'v.published_at', 'ar.title as title_ar', 'ar.slug as slug_ar', 'en.title as title_en', 'en.slug as slug_en'])->all();
        // The kinds' order (S3.5): the enum's, so no database function is needed for it; the Other ones by when they were
        // made (a ULID), the order the query gave and a stable sort keeps (the builder's pick).
        $order = array_flip(array_map(static fn (PolicyKind $kind): string => $kind->value, PolicyKind::cases()));
        usort($rows, static fn (stdClass $a, stdClass $b): int => ($order[(string) $a->kind] ?? PHP_INT_MAX) <=> ($order[(string) $b->kind] ?? PHP_INT_MAX));

        return array_map(static fn (stdClass $row): array => [
            'id' => strtolower((string) $row->id),
            'kind' => (string) $row->kind,
            'version' => (int) $row->text_version,
            'updated' => (string) self::iso($row->published_at),
            'title_ar' => (string) $row->title_ar,
            'slug_ar' => (string) $row->slug_ar,
            'title_en' => Rows::text($row->title_en),
            'slug_en' => Rows::text($row->slug_en),
        ], $rows);
    }

    public function policyVersionSlugs(string $storeId, array $versions): array
    {
        if ($versions === []) {
            return [];
        }

        $rows = $this->db->table('content.policy_periods')
            ->where('store_id', strtolower($storeId))
            ->where(function ($query) use ($versions): void {
                foreach ($versions as [$policyId, $number]) {
                    $query->orWhere(fn ($one) => $one->where('policy_id', strtolower($policyId))->where('number', $number));
                }
            })
            ->orderBy('started_at')
            ->get(['policy_id', 'number', 'slug_ar', 'slug_en'])
            ->all();
        $slugs = [];

        // In start order: the last one read wins.
        foreach ($rows as $row) {
            /** @var stdClass $row */
            $slugs[strtolower((string) $row->policy_id).':'.(int) $row->number] = ['ar' => (string) $row->slug_ar, 'en' => (string) $row->slug_en];
        }

        return $slugs;
    }

    public function previewTheme(string $themeId, string $storeId): ?array
    {
        $theme = $this->db->table('content.themes as t')->join('content.theme_stores as s', 's.theme_id', '=', 't.id')
            ->where('t.id', strtolower($themeId))->where('s.store_id', strtolower($storeId))
            ->first(['t.id', 't.slug', 't.name_ar', 't.name_en']);

        if (! $theme instanceof stdClass) {
            return null;
        }

        // Shown whatever its dates: a preview is of the theme as it will look (content.md W5b).
        $theme->starts_at = null;
        $theme->ends_at = null;

        return [...$this->themes([$theme])[0], 'starts' => null, 'ends' => null, 'name_ar' => (string) $theme->name_ar, 'name_en' => Rows::text($theme->name_en)];
    }

    /**
     * Themes with their parts' words and images, each image as its sizes' addresses.
     *
     * @param  list<stdClass>  $themes
     * @return list<array{id: string, slug: string, parts: array<string, array<string, mixed>>, starts: string|null, ends: string|null}>
     */
    private function themes(array $themes): array
    {
        $ids = array_map(static fn (stdClass $theme): string => (string) $theme->id, $themes);

        if ($ids === []) {
            return [];
        }

        /** @var list<stdClass> $parts */
        $parts = $this->db->table('content.theme_parts')->whereIn('theme_id', $ids)->get(['theme_id', 'part', 'text_ar', 'text_en', 'link', 'extras'])->all();
        /** @var list<stdClass> $images */
        $images = $this->db->table('content.theme_part_images')->whereIn('theme_id', $ids)->get(['theme_id', 'part', 'slot', 'locale', 'media_id'])->all();
        $urls = $this->urls(array_map(static fn (stdClass $image): string => (string) $image->media_id, $images));
        $kept = [];

        foreach ($parts as $part) {
            $kept[(string) $part->theme_id][(string) $part->part] = [
                'text_ar' => Rows::text($part->text_ar),
                'text_en' => Rows::text($part->text_en),
                'link' => Rows::text($part->link),
                'extras' => Rows::decode($part->extras),
                'images' => [],
            ];
        }

        foreach ($images as $image) {
            $sizes = $urls[(string) $image->media_id] ?? [];

            // One whose sizes are not ready, or failed, draws as if left empty (§1.8).
            if ($sizes !== [] && isset($kept[(string) $image->theme_id][(string) $image->part])) {
                $kept[(string) $image->theme_id][(string) $image->part]['images']["{$image->slot}:{$image->locale}"] = $sizes;
            }
        }

        return array_map(static fn (stdClass $theme): array => [
            'id' => (string) $theme->id,
            'slug' => (string) $theme->slug,
            'parts' => $kept[(string) $theme->id] ?? [],
            'starts' => self::iso($theme->starts_at),
            'ends' => self::iso($theme->ends_at),
        ], $themes);
    }

    public function home(string $storeId): array
    {
        $storeId = strtolower($storeId);
        $now = Rows::at(Moments::now());

        /** @var list<stdClass> $sections */
        /** @var list<stdClass> $sections */
        $sections = $this->db->table('content.home_sections')->where('store_id', $storeId)->where('is_visible', true)
            ->orderBy('position')->orderBy('id')
            ->get(['id', 'type', 'settings'])->all();

        // The logos band reads the store's published partners ticked for the strip, in their dragged order
        // (changes-2026-12.md §2.4, Q15 (a)): the same one query the logos took before.
        /** @var list<stdClass> $logos */
        $logos = $this->db->table('content.partners as p')
            ->join('content.partner_translations as ar', static fn (JoinClause $text) => $text->on('ar.partner_id', '=', 'p.id')->where('ar.locale', 'ar'))
            ->join('content.partner_translations as en', static fn (JoinClause $text) => $text->on('en.partner_id', '=', 'p.id')->where('en.locale', 'en'))
            ->where('p.store_id', $storeId)->where('p.status', 'PUBLISHED')->where('p.on_strip', true)->whereNotNull('p.logo_media')
            ->orderBy('p.strip_position')->orderBy('p.id')->limit(DocumentWriter::STRIP_MAX)
            ->get(['p.logo_media as media_id', 'ar.title as name_ar', 'en.title as name_en', 'ar.slug as slug_ar', 'en.slug as slug_en'])->all();
        $partners = array_map(static fn (stdClass $logo): array => [
            'name_ar' => (string) $logo->name_ar,
            'name_en' => (string) $logo->name_en,
            'slug_ar' => (string) $logo->slug_ar,
            'slug_en' => (string) $logo->slug_en,
            'media_id' => (string) $logo->media_id,
        ], $logos);

        /** @var list<stdClass> $banners */
        $banners = $this->shownBanners($storeId, 'HOME_HERO', $now)
            ->get(['id', 'placement', 'link', 'alt_ar', 'alt_en', 'starts_at', 'ends_at', 'title_ar', 'title_en', 'line_ar', 'line_en', 'button_ar', 'button_en'])->all();
        $images = $this->bannerImages($banners);

        /** @var list<stdClass> $projects */
        $projects = $this->latest('content.projects', 'content.project_translations', 'project_id', $storeId, 1)
            ->addSelect(['ar.city as line_ar', 'en.city as line_en', 'ar.client_name as client_ar', 'en.client_name as client_en'])
            ->selectSub($this->db->table('content.project_photos')->select('media_id')->whereColumn('project_id', 'p.id')->orderBy('position')->limit(1), 'media_id')
            ->get()->all();

        /** @var list<stdClass> $posts */
        $posts = $this->latest('content.blog_posts', 'content.blog_post_translations', 'post_id', $storeId, 2)
            ->addSelect(['ar.summary as line_ar', 'en.summary as line_en', 'p.cover_media_id as media_id'])
            ->get()->all();

        $urls = $this->urls([
            ...array_map(static fn (stdClass $logo): string => (string) $logo->media_id, $logos),
            ...array_map(static fn (stdClass $image): string => (string) $image->media_id, $images),
            ...array_map(static fn (stdClass $document): ?string => Rows::text($document->media_id), [...$projects, ...$posts]),
        ]);

        $bannerImages = [];

        foreach ($images as $image) {
            $bannerImages[(string) $image->banner_id]["{$image->kind}:{$image->locale}"] = $urls[(string) $image->media_id] ?? [];
        }

        $document = static fn (stdClass $row): array => [
            'id' => (string) $row->id,
            'title_ar' => (string) $row->title_ar,
            'title_en' => (string) $row->title_en,
            'slug_ar' => (string) $row->slug_ar,
            'slug_en' => (string) $row->slug_en,
            'line_ar' => Rows::text($row->line_ar),
            'line_en' => Rows::text($row->line_en),
            'image' => $urls[(string) $row->media_id] ?? [],
            // A project's client; a post has none (flags-2026-11.md S4.1).
            'client_ar' => Rows::text($row->client_ar ?? null),
            'client_en' => Rows::text($row->client_en ?? null),
        ];

        return [
            'sections' => array_map(static fn (stdClass $section): array => [
                'type' => (string) $section->type,
                'settings' => Rows::decode($section->settings),
                'logos' => (string) $section->type === 'CLIENT_LOGOS' ? array_map(static fn (array $partner): array => [
                    'name_ar' => $partner['name_ar'],
                    'name_en' => $partner['name_en'],
                    // Our own partner page, never the partner's site (§2.4): a shop path, per language.
                    'link_ar' => '/partners/'.$partner['slug_ar'],
                    'link_en' => '/partners/'.$partner['slug_en'],
                    'image' => $urls[$partner['media_id']] ?? [],
                ], $partners) : [],
            ], $sections),
            'banners' => array_map(static fn (stdClass $banner): array => [
                'id' => (string) $banner->id,
                'placement' => (string) $banner->placement,
                'link' => Rows::text($banner->link),
                'alt_ar' => Rows::text($banner->alt_ar),
                'alt_en' => Rows::text($banner->alt_en),
                'images' => $bannerImages[(string) $banner->id] ?? [],
                'starts' => self::iso($banner->starts_at),
                'ends' => self::iso($banner->ends_at),
                'title_ar' => Rows::text($banner->title_ar),
                'title_en' => Rows::text($banner->title_en),
                'line_ar' => Rows::text($banner->line_ar),
                'line_en' => Rows::text($banner->line_en),
                'button_ar' => Rows::text($banner->button_ar),
                'button_en' => Rows::text($banner->button_en),
            ], $banners),
            'projects' => array_map($document, $projects),
            'posts' => array_map($document, $posts),
        ];
    }

    private function shownBanners(string $storeId, string $placement, ?string $now): Builder
    {
        return $this->db->table('content.banners')
            ->where('store_id', $storeId)->where('placement', $placement)->where('is_scheduled', true)
            ->where(static fn (Builder $open) => $open->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->orderBy('position')->orderBy('id');
    }

    /**
     * @param  array<int, stdClass>  $banners
     * @return list<stdClass>
     */
    private function bannerImages(array $banners): array
    {
        if ($banners === []) {
            return [];
        }

        /** @var list<stdClass> $images */
        $images = $this->db->table('content.banner_images')
            ->whereIn('banner_id', array_map(static fn (stdClass $banner): string => (string) $banner->id, $banners))
            ->get(['banner_id', 'kind', 'locale', 'media_id'])->all();

        return $images;
    }

    private function latest(string $items, string $texts, string $owner, string $storeId, int $limit): Builder
    {
        return $this->db->table("{$items} as p")
            ->join("{$texts} as ar", static fn (JoinClause $text) => $text->on("ar.{$owner}", '=', 'p.id')->where('ar.locale', 'ar'))
            ->join("{$texts} as en", static fn (JoinClause $text) => $text->on("en.{$owner}", '=', 'p.id')->where('en.locale', 'en'))
            ->where('p.store_id', $storeId)->where('p.status', 'PUBLISHED')
            ->select(['p.id', 'ar.title as title_ar', 'en.title as title_en', 'ar.slug as slug_ar', 'en.slug as slug_en'])
            ->orderByDesc('p.published_at')->orderByDesc('p.id')
            ->limit($limit);
    }

    /**
     * @param  list<string|null>  $ids
     * @return array<string, array<string, array<string, string>>> media id => its sizes' addresses
     */
    private function urls(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (?string $id): bool => $id !== null)));

        return array_map(static fn ($urls): array => $urls->variants, $ids === [] ? [] : $this->platform->mediaUrlsOf($ids));
    }

    private static function iso(mixed $value): ?string
    {
        return Rows::moment($value)?->format(DATE_ATOM);
    }
}
