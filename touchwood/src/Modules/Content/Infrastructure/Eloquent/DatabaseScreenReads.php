<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\Eloquent;

use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Content\Application\Moments;
use Modules\Content\Application\Query\ScreenReads;
use Modules\Content\Domain\Model\BannerPlacement;
use Modules\Content\Domain\Model\DocumentKind;
use Modules\Content\Domain\Model\Publication;
use Modules\Content\Domain\ValueObject\Schedule;
use stdClass;

/** `ScreenReads` in SQL (content.md §4.4): each list one query, its counts one more. */
final readonly class DatabaseScreenReads implements ScreenReads
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function banners(string $storeId, BannerPlacement $placement): array
    {
        $storeId = strtolower($storeId);

        /** @var list<stdClass> $rows */
        $rows = $this->db->table('content.banners as b')
            ->select(['b.id', 'b.name', 'b.category_id', 'b.is_scheduled', 'b.starts_at', 'b.ends_at', 'b.position', 'b.version'])
            ->selectSub($this->db->table('content.banner_images')->select('media_id')->whereColumn('banner_id', 'b.id')->orderBy('kind')->orderBy('locale')->limit(1), 'thumbnail')
            ->where('b.store_id', $storeId)->where('b.placement', $placement->value)
            ->orderBy('b.position')->orderBy('b.id')
            ->limit(500)
            ->get()->all();
        $counts = array_fill_keys(array_map(static fn (BannerPlacement $case): string => $case->value, BannerPlacement::cases()), 0);

        foreach ($this->db->table('content.banners')->where('store_id', $storeId)->groupBy('placement')->get(['placement', $this->db->raw('count(*) AS n')]) as $count) {
            /** @var stdClass $count */
            $counts[(string) $count->placement] = (int) $count->n;
        }

        $now = Moments::now();

        return [
            'rows' => array_map(static fn (stdClass $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
                'categoryId' => Rows::text($row->category_id),
                'state' => (new Schedule((bool) $row->is_scheduled, Rows::moment($row->starts_at), Rows::moment($row->ends_at)))->state($now)->value,
                'startsAt' => Rows::moment($row->starts_at)?->format(DATE_ATOM),
                'endsAt' => Rows::moment($row->ends_at)?->format(DATE_ATOM),
                'position' => (int) $row->position,
                'version' => (int) $row->version,
                'thumbnail' => Rows::text($row->thumbnail),
            ], $rows),
            'counts' => $counts,
        ];
    }

    public function popups(string $storeId, ?string $after): array
    {
        $query = $this->db->table('content.popups')->where('store_id', strtolower($storeId));

        if ($after !== null) {
            $at = $this->db->table('content.popups')->where('id', strtolower($after))->where('store_id', strtolower($storeId))->first(['created_at', 'id']);

            if (! $at instanceof stdClass) {
                return [];
            }

            $query->whereRowValues(['created_at', 'id'], '<', [(string) $at->created_at, (string) $at->id]);
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('created_at')->orderByDesc('id')->limit(self::PAGE)
            ->get(['id', 'name', 'is_scheduled', 'starts_at', 'ends_at', 'version'])->all();
        $now = Moments::now();

        return array_map(static fn (stdClass $row): array => [
            'id' => (string) $row->id,
            'name' => (string) $row->name,
            'state' => (new Schedule((bool) $row->is_scheduled, Rows::moment($row->starts_at), Rows::moment($row->ends_at)))->state($now)->value,
            'startsAt' => Rows::moment($row->starts_at)?->format(DATE_ATOM),
            'endsAt' => Rows::moment($row->ends_at)?->format(DATE_ATOM),
            'version' => (int) $row->version,
        ], $rows);
    }

    public function smartBars(string $storeId): array
    {
        /** @var list<stdClass> $rows */
        $rows = $this->db->table('content.smart_bars')->where('store_id', strtolower($storeId))
            ->orderByDesc('created_at')->orderByDesc('id')->limit(500)
            ->get(['id', 'scope', 'category_id', 'run_id', 'message_ar', 'message_en', 'link', 'starts_at', 'ends_at'])->all();
        $now = Moments::now();

        return array_map(static fn (stdClass $row): array => [
            'id' => (string) $row->id,
            'scope' => (string) $row->scope,
            'categoryId' => Rows::text($row->category_id),
            'runId' => Rows::text($row->run_id),
            'messageAr' => (string) $row->message_ar,
            'messageEn' => (string) $row->message_en,
            'link' => Rows::text($row->link),
            // No draft: a smart bar is live inside its dates (§1.9), ended after its end.
            'state' => (new Schedule(true, Rows::moment($row->starts_at), Rows::moment($row->ends_at)))->state($now)->value,
            'startsAt' => Rows::moment($row->starts_at)?->format(DATE_ATOM),
            'endsAt' => Rows::moment($row->ends_at)?->format(DATE_ATOM),
        ], $rows);
    }

    public function partners(string $storeId): array
    {
        /** @var list<stdClass> $rows */
        $rows = $this->db->table('content.partners as p')
            ->join('content.partner_translations as ar', static fn (JoinClause $text) => $text->on('ar.partner_id', '=', 'p.id')->where('ar.locale', 'ar'))
            ->leftJoin('content.partner_translations as en', static fn (JoinClause $text) => $text->on('en.partner_id', '=', 'p.id')->where('en.locale', 'en'))
            ->where('p.store_id', strtolower($storeId))
            ->orderBy('p.strip_position')->orderBy('p.id')
            ->get(['p.id', 'p.kind', 'p.status', 'p.on_strip', 'p.logo_media', 'ar.title as name_ar', 'en.title as name_en', 'ar.country as country_ar', 'en.country as country_en'])->all();

        return array_map(static fn (stdClass $row): array => [
            'id' => strtolower((string) $row->id),
            'kind' => (string) $row->kind,
            'status' => (string) $row->status,
            'onStrip' => (bool) $row->on_strip,
            'nameAr' => (string) $row->name_ar,
            'nameEn' => Rows::text($row->name_en),
            'countryAr' => Rows::text($row->country_ar),
            'countryEn' => Rows::text($row->country_en),
            'logoMediaId' => Rows::text($row->logo_media),
        ], $rows);
    }

    public function partnerChoices(string $storeId): array
    {
        return array_map(static fn (array $row): array => ['id' => $row['id'], 'nameAr' => $row['nameAr'], 'nameEn' => $row['nameEn'], 'published' => $row['status'] === Publication::Published->value], $this->partners($storeId));
    }

    public function documents(DocumentKind $kind, string $storeId, ?Publication $tab, ?string $after, ?string $categoryId): array
    {
        $tables = DocumentTables::of($kind);
        $storeId = strtolower($storeId);
        $query = $this->db->table("{$tables->items} as d")
            ->join("{$tables->texts} as ar", static fn (JoinClause $text) => $text->on("ar.{$tables->owner}", '=', 'd.id')->where('ar.locale', 'ar'))
            ->leftJoin("{$tables->texts} as en", static fn (JoinClause $text) => $text->on("en.{$tables->owner}", '=', 'd.id')->where('en.locale', 'en'))
            ->select(['d.id', 'd.status', 'd.published_at', 'd.updated_at', 'd.updated_by', 'd.version'])
            ->addSelect($kind === DocumentKind::Post ? 'd.category_id' : $this->db->raw('NULL AS category_id'))
            ->addSelect(['ar.title as title_ar', 'ar.slug as slug_ar', 'en.title as title_en', 'en.slug as slug_en'])
            ->where('d.store_id', $storeId);

        if ($tab !== null) {
            $query->where('d.status', $tab->value);
        }

        if ($kind === DocumentKind::Post && $categoryId !== null) {
            $query->where('d.category_id', strtolower($categoryId));
        }

        if ($after !== null) {
            $at = $this->db->table($tables->items)->where('id', strtolower($after))->where('store_id', $storeId)->first(['updated_at', 'id']);

            if (! $at instanceof stdClass) {
                return ['rows' => [], 'counts' => $this->documentCounts($tables->items, $storeId)];
            }

            $query->whereRowValues(['d.updated_at', 'd.id'], '<', [(string) $at->updated_at, (string) $at->id]);
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('d.updated_at')->orderByDesc('d.id')->limit(self::PAGE)->get()->all();

        return [
            'rows' => array_map(static fn (stdClass $row): array => [
                'id' => (string) $row->id,
                'status' => (string) $row->status,
                'titleAr' => (string) $row->title_ar,
                'titleEn' => Rows::text($row->title_en),
                'addressAr' => $kind->pathPrefix().$row->slug_ar,
                'addressEn' => $row->slug_en === null ? null : $kind->pathPrefix().$row->slug_en,
                'categoryId' => Rows::text($row->category_id),
                'publishedAt' => Rows::moment($row->published_at)?->format(DATE_ATOM),
                'changedAt' => Rows::moment($row->updated_at)?->format(DATE_ATOM),
                'changedBy' => Rows::text($row->updated_by),
                'version' => (int) $row->version,
            ], $rows),
            'counts' => $this->documentCounts($tables->items, $storeId),
        ];
    }

    public function policies(?array $storeIds, Publication $tab, ?string $after): array
    {
        // Only the policies serving one of the reader's stores, when they hold the job in some only (S3.7).
        $held = $storeIds === null ? null : array_map(strtolower(...), $storeIds);

        if ($held === []) {
            return ['rows' => [], 'counts' => [Publication::Published->value => 0, Publication::Draft->value => 0]];
        }

        $query = $this->db->table('content.policies as p')
            ->join('content.policy_translations as ar', static fn (JoinClause $text) => $text->on('ar.policy_id', '=', 'p.id')->where('ar.locale', 'ar'))
            ->leftJoin('content.policy_translations as en', static fn (JoinClause $text) => $text->on('en.policy_id', '=', 'p.id')->where('en.locale', 'en'))
            ->where('p.status', $tab->value);
        $this->servedIn($query, $held);

        if ($after !== null) {
            $at = $this->db->table('content.policies')->where('id', strtolower($after))->first(['updated_at', 'id']);

            if (! $at instanceof stdClass) {
                return ['rows' => [], 'counts' => $this->policyCounts($held)];
            }

            $query->whereRowValues(['p.updated_at', 'p.id'], '<', [(string) $at->updated_at, (string) $at->id]);
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('p.updated_at')->orderByDesc('p.id')->limit(self::PAGE)
            ->get(['p.id', 'p.kind', 'p.status', 'p.text_version', 'p.version', 'p.updated_at', 'p.updated_by', 'ar.title as title_ar', 'en.title as title_en'])->all();
        $stores = [];

        if ($rows !== []) {
            // The page's rows' stores, in one read.
            foreach ($this->db->table('content.policy_stores')->whereIn('policy_id', array_map(static fn (stdClass $row): string => (string) $row->id, $rows))->orderBy('store_id')->get(['policy_id', 'store_id']) as $store) {
                /** @var stdClass $store */
                $stores[(string) $store->policy_id][] = strtolower((string) $store->store_id);
            }
        }

        return [
            'rows' => array_map(static fn (stdClass $row): array => [
                'id' => strtolower((string) $row->id),
                'kind' => (string) $row->kind,
                'status' => (string) $row->status,
                'textVersion' => (int) $row->text_version,
                'version' => (int) $row->version,
                'titleAr' => (string) $row->title_ar,
                'titleEn' => Rows::text($row->title_en),
                'stores' => $stores[(string) $row->id] ?? [],
                'changedAt' => Rows::moment($row->updated_at)?->format(DATE_ATOM),
                'changedBy' => Rows::text($row->updated_by),
            ], $rows),
            'counts' => $this->policyCounts($held),
        ];
    }

    public function blogCategories(string $storeId): array
    {
        /** @var list<stdClass> $rows */
        $rows = $this->db->table('content.blog_categories as c')
            ->select(['c.id', 'c.name_ar', 'c.name_en', 'c.slug_ar', 'c.slug_en', 'c.position'])
            ->selectSub($this->db->table('content.blog_posts as p')->selectRaw('count(*)')->whereColumn('p.category_id', 'c.id'), 'posts')
            ->where('c.store_id', strtolower($storeId))
            ->orderBy('c.position')->orderBy('c.id')
            ->get()->all();

        return array_map(static fn (stdClass $row): array => [
            'id' => (string) $row->id,
            'nameAr' => (string) $row->name_ar,
            'nameEn' => (string) $row->name_en,
            'slugAr' => (string) $row->slug_ar,
            'slugEn' => (string) $row->slug_en,
            'position' => (int) $row->position,
            'posts' => (int) $row->posts,
        ], $rows);
    }

    public function links(string $storeId): array
    {
        $storeId = strtolower($storeId);
        /** @var list<stdClass> $rows */
        $rows = $this->db->table('content.footers')
            ->crossJoin($this->db->raw("jsonb_path_query(columns, 'strict $.**.link') AS l(v)"))
            ->selectRaw("'footer' AS place, store_id AS id, l.v #>> '{}' AS link")
            ->whereRaw("jsonb_typeof(l.v) = 'string'")->where('store_id', $storeId)
            ->unionAll($this->db->table('content.home_sections')
                ->crossJoin($this->db->raw("jsonb_path_query(settings, 'strict $.**.link') AS l(v)"))
                ->selectRaw("'home_section', id, l.v #>> '{}'")
                ->whereRaw("jsonb_typeof(l.v) = 'string'")->where('store_id', $storeId))
            ->unionAll($this->db->table('content.home_sections as s')->join('content.home_section_media as m', 'm.section_id', '=', 's.id')
                ->selectRaw("'home_section', s.id, m.link")->where('s.store_id', $storeId)->whereNotNull('m.link'))
            ->unionAll($this->db->table('content.banners')->selectRaw("'banner', id, link")->where('store_id', $storeId)->whereNotNull('link'))
            ->unionAll($this->db->table('content.bars')->selectRaw("'bar', store_id, link")->where('store_id', $storeId)->whereNotNull('link'))
            ->unionAll($this->db->table('content.smart_bars')->selectRaw("'smart_bar', id, link")->where('store_id', $storeId)->whereNotNull('link'))
            ->unionAll($this->db->table('content.popups')->selectRaw("'popup', id, link")->where('store_id', $storeId)->whereNotNull('link'))
            ->get()->all();

        return array_map(static fn (stdClass $row): array => ['place' => (string) $row->place, 'id' => (string) $row->id, 'link' => (string) $row->link], $rows);
    }

    public function campaigns(string $storeId, ?string $tab, ?string $after, ?array $heldStores = null): array
    {
        $storeId = strtolower($storeId);
        $counts = ['all' => 0, 'scheduled' => 0, 'live' => 0, 'ended' => 0];
        $held = $heldStores === null ? null : array_map(strtolower(...), $heldStores);
        // A campaign with a run in a store the reader holds no job in is not theirs to open (§1.7 #5): left out
        // of the rows and the counts alike, in the query, so a page is never short (lesson 69).
        $onlyHeld = static function (Builder $query, string $runs) use ($held): void {
            if ($held !== null) {
                $query->whereNotExists(static fn (Builder $other) => $other->from('content.campaign_runs as o')->whereColumn('o.campaign_id', "{$runs}.campaign_id")->whereNotIn('o.store_id', $held === [] ? [''] : $held));
            }
        };
        $countQuery = $this->db->table('content.campaign_runs as r')->where('r.store_id', $storeId)->groupBy('r.state');
        $onlyHeld($countQuery, 'r');

        foreach ($countQuery->get(['r.state', $this->db->raw('count(*) AS n')]) as $count) {
            /** @var stdClass $count */
            $key = match ((string) $count->state) {
                'SCHEDULED' => 'scheduled',
                'LIVE' => 'live',
                'ENDED', 'CANCELLED' => 'ended',
                default => null,
            };
            $counts['all'] += (int) $count->n;

            if ($key !== null) {
                $counts[$key] += (int) $count->n;
            }
        }

        $query = $this->db->table('content.campaigns as c')
            ->join('content.campaign_runs as r', static fn ($join) => $join->on('r.campaign_id', '=', 'c.id')->where('r.store_id', '=', $storeId))
            ->select(['c.id', 'c.name_ar', 'c.name_en', 'c.theme_id', 'c.version', 'r.id as run_id', 'r.state', 'r.starts_at', 'r.ends_at', 'r.notice_id']);
        $onlyHeld($query, 'r');
        $states = match ($tab) {
            'scheduled' => ['SCHEDULED'],
            'live' => ['LIVE'],
            'ended' => ['ENDED', 'CANCELLED'],
            default => null,
        };

        if ($states !== null) {
            $query->whereIn('r.state', $states);
        }

        if ($after !== null && ! $this->after($query, 'c', 'content.campaigns', $after)) {
            return ['rows' => [], 'counts' => $counts];
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('c.created_at')->orderByDesc('c.id')->limit(self::PAGE)->get()->all();
        $ids = array_map(static fn (stdClass $row): string => (string) $row->id, $rows);
        $runs = [];

        foreach ($ids === [] ? [] : $this->db->table('content.campaign_runs')->whereIn('campaign_id', $ids)->orderBy('store_id')->get(['id', 'campaign_id', 'store_id', 'state']) as $run) {
            /** @var stdClass $run */
            $runs[(string) $run->campaign_id][] = ['runId' => (string) $run->id, 'storeId' => (string) $run->store_id, 'state' => (string) $run->state];
        }

        $themeIds = array_values(array_unique(array_filter(array_map(static fn (stdClass $row): ?string => Rows::text($row->theme_id), $rows))));
        $themes = [];

        foreach ($themeIds === [] ? [] : $this->db->table('content.themes')->whereIn('id', $themeIds)->get(['id', 'name_ar', 'name_en']) as $theme) {
            /** @var stdClass $theme */
            $themes[(string) $theme->id] = ['nameAr' => (string) $theme->name_ar, 'nameEn' => Rows::text($theme->name_en)];
        }

        return [
            'rows' => array_map(static fn (stdClass $row): array => [
                'id' => (string) $row->id,
                'nameAr' => (string) $row->name_ar,
                'nameEn' => Rows::text($row->name_en),
                'version' => (int) $row->version,
                'runId' => (string) $row->run_id,
                'state' => (string) $row->state,
                'startsAt' => Rows::moment($row->starts_at)?->format(DATE_ATOM),
                'endsAt' => Rows::moment($row->ends_at)?->format(DATE_ATOM),
                'noticeId' => Rows::text($row->notice_id),
                'runs' => $runs[(string) $row->id] ?? [],
                'theme' => $row->theme_id === null ? null : ($themes[(string) $row->theme_id] ?? null),
            ], $rows),
            'counts' => $counts,
        ];
    }

    public function themes(?string $after): array
    {
        $query = $this->db->table('content.themes as t')->select(['t.id', 't.name_ar', 't.name_en', 't.is_scheduled', 't.starts_at_local', 't.ends_at_local', 't.version']);

        if ($after !== null && ! $this->after($query, 't', 'content.themes', $after)) {
            return [];
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('t.created_at')->orderByDesc('t.id')->limit(self::PAGE)->get()->all();
        $ids = array_map(static fn (stdClass $row): string => (string) $row->id, $rows);
        $stores = [];
        $parts = [];

        if ($ids !== []) {
            foreach ($this->db->table('content.theme_stores')->whereIn('theme_id', $ids)->orderBy('store_id')->get(['theme_id', 'store_id', 'starts_at', 'ends_at']) as $store) {
                /** @var stdClass $store */
                $stores[(string) $store->theme_id][] = ['storeId' => (string) $store->store_id, 'startsAt' => Rows::moment($store->starts_at), 'endsAt' => Rows::moment($store->ends_at)];
            }

            foreach ($this->db->table('content.theme_parts')->whereIn('theme_id', $ids)->groupBy('theme_id')->get(['theme_id', $this->db->raw('count(*) AS n')]) as $count) {
                /** @var stdClass $count */
                $parts[(string) $count->theme_id] = (int) $count->n;
            }
        }

        return array_map(static fn (stdClass $row): array => [
            'id' => (string) $row->id,
            'nameAr' => (string) $row->name_ar,
            'nameEn' => Rows::text($row->name_en),
            'isScheduled' => (bool) $row->is_scheduled,
            'startsLocal' => substr((string) $row->starts_at_local, 0, 16),
            'endsLocal' => substr((string) $row->ends_at_local, 0, 16),
            'version' => (int) $row->version,
            'stores' => $stores[(string) $row->id] ?? [],
            'parts' => $parts[(string) $row->id] ?? 0,
        ], $rows);
    }

    public function themeChoices(DateTimeImmutable $now): array
    {
        $at = Rows::at($now);

        return array_values(array_map(static fn (stdClass $row): array => ['id' => (string) $row->id, 'nameAr' => (string) $row->name_ar, 'nameEn' => Rows::text($row->name_en)], $this->db->table('content.themes as t')
            ->where(static fn ($open) => $open->where('t.is_scheduled', false)->orWhereExists(static fn ($left) => $left->from('content.theme_stores as s')->whereColumn('s.theme_id', 't.id')->where('s.ends_at', '>', $at)))
            ->orderByDesc('t.created_at')->orderByDesc('t.id')->limit(200)->get(['t.id', 't.name_ar', 't.name_en'])->all()));
    }

    public function campaignsOfTheme(string $themeId): array
    {
        return array_values(array_map(static fn (stdClass $row): array => ['id' => (string) $row->id, 'nameAr' => (string) $row->name_ar, 'nameEn' => Rows::text($row->name_en)], $this->db->table('content.campaigns')
            ->where('theme_id', strtolower($themeId))->orderByDesc('created_at')->orderByDesc('id')->limit(50)->get(['id', 'name_ar', 'name_en'])->all()));
    }

    /**
     * A keyset page after the row named, newest first by its `created_at` then its id; false when the row is not there.
     */
    private function after(Builder $query, string $alias, string $table, string $after): bool
    {
        $at = $this->db->table($table)->where('id', strtolower($after))->first(['created_at', 'id']);

        if (! $at instanceof stdClass) {
            return false;
        }

        $query->where(static fn ($older) => $older->where("{$alias}.created_at", '<', $at->created_at)->orWhere(static fn ($same) => $same->where("{$alias}.created_at", '=', $at->created_at)->where("{$alias}.id", '<', $at->id)));

        return true;
    }

    /**
     * Only the policies serving one of the `$held` stores; every policy when null.
     *
     * @param  list<string>|null  $held
     */
    private function servedIn(Builder $query, ?array $held): void
    {
        if ($held !== null) {
            $query->whereIn('p.id', $this->db->table('content.policy_stores')->select('policy_id')->whereIn('store_id', $held));
        }
    }

    /**
     * Each tab's count among the policies serving the reader's stores.
     *
     * @param  list<string>|null  $held
     * @return array<string, int>
     */
    private function policyCounts(?array $held): array
    {
        $counts = [Publication::Published->value => 0, Publication::Draft->value => 0];
        $query = $this->db->table('content.policies as p')->groupBy('p.status');
        $this->servedIn($query, $held);

        foreach ($query->get(['p.status', $this->db->raw('count(*) AS n')]) as $count) {
            /** @var stdClass $count */
            $counts[(string) $count->status] = (int) $count->n;
        }

        return $counts;
    }

    /**
     * @return array<string, int> each tab's count
     */
    private function documentCounts(string $items, string $storeId): array
    {
        $counts = [Publication::Published->value => 0, Publication::Draft->value => 0];

        foreach ($this->db->table($items)->where('store_id', $storeId)->groupBy('status')->get(['status', $this->db->raw('count(*) AS n')]) as $count) {
            /** @var stdClass $count */
            $counts[(string) $count->status] = (int) $count->n;
        }

        return $counts;
    }
}
