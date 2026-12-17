<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\Eloquent;

use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Content\Application\Query\Shop\ShopDocuments;
use Modules\Content\Domain\Model\DocumentKind;
use stdClass;

/**
 * `ShopDocuments` in SQL (content.md §4.5): an item's page is **two reads** - the item with its words in both languages,
 * then its body's files, products, photos and a project's videos together - and a list one. Only `PUBLISHED` rows answer. A language is
 * only ever `ar` or `en` when it names a column.
 */
final readonly class DatabaseShopDocuments implements ShopDocuments
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function published(DocumentKind $kind, string $storeId, string $locale, string $slug): ?array
    {
        $tables = DocumentTables::of($kind);
        $locale = self::locale($locale);
        $other = $locale === 'ar' ? 'en' : 'ar';
        $query = $this->db->table("{$tables->items} as i")
            ->join("{$tables->texts} as t", static fn (JoinClause $text) => $text->on("t.{$tables->owner}", '=', 'i.id')->where('t.locale', $locale))
            ->leftJoin("{$tables->texts} as o", static fn (JoinClause $text) => $text->on("o.{$tables->owner}", '=', 'i.id')->where('o.locale', $other))
            ->where('i.store_id', strtolower($storeId))->where('t.slug', $slug)->where('i.status', 'PUBLISHED')
            ->select(['i.id', 'i.published_at', "i.share_media_{$locale} as share", 't.title', 't.slug', 't.body', 't.seo_title', 't.seo_description', 'o.slug as other_slug']);

        if ($kind === DocumentKind::Post) {
            $query->leftJoin('content.blog_categories as c', 'c.id', '=', 'i.category_id')
                ->addSelect(['t.summary', 't.cover_alt', 'i.cover_media_id', "c.name_{$locale} as category_name", "c.slug_{$locale} as category_slug"]);
        }

        if ($kind === DocumentKind::Project) {
            // The partner it was made with (changes-2026-12.md §2.4): its address here while it is published, in the same read.
            $query->leftJoin('content.partners as pa', static fn (JoinClause $partner) => $partner->on('pa.id', '=', 'i.partner_id')->where('pa.status', 'PUBLISHED'))
                ->leftJoin('content.partner_translations as pt', static fn (JoinClause $text) => $text->on('pt.partner_id', '=', 'pa.id')->where('pt.locale', $locale))
                ->addSelect(['t.city', 't.client_name', 'i.client_logo_media', 'i.client_link', 'pt.slug as partner_slug', 'pt.title as partner_name']);
        }

        if ($kind === DocumentKind::Partner) {
            $query->addSelect(['t.city', 't.country', 't.address', 't.hours', 'i.kind', 'i.logo_media', 'i.latitude', 'i.longitude', 'i.phones', 'i.website']);
        }

        $row = $query->first();

        if (! $row instanceof stdClass) {
            return null;
        }

        $id = (string) $row->id;
        // The body's files in this language, the products and the photos, in one read.
        $parts = $this->db->table($tables->images)->selectRaw("'image' AS what, ref, media_id::text AS id, alt, 0 AS position")
            ->where($tables->owner, $id)->where('locale', $locale);

        if ($tables->products !== null) {
            $parts->unionAll($this->db->table($tables->products)->selectRaw("'product', NULL, product_id::text, NULL, position")->where($tables->owner, $id));
        }

        if ($tables->photos !== null) {
            $parts->unionAll($this->db->table($tables->photos)->selectRaw("'photo', NULL, media_id::text, NULL, position")->where($tables->owner, $id));
        }

        // A project's videos (flags-2026-11.md S4.4) in the same read: each one's id and its title in this language.
        if ($kind === DocumentKind::Project) {
            $parts->unionAll($this->db->table('content.project_videos')->selectRaw("'video', NULL, video_id, title_{$locale}, position")->where('project_id', $id));
        }

        // A partner's categories (changes-2026-12.md §2.2) in the same read, in their order.
        if ($kind === DocumentKind::Partner) {
            $parts->unionAll($this->db->table('content.partner_categories')->selectRaw("'category', NULL, category_id::text, NULL, position")->where('partner_id', $id));
        }

        /** @var list<stdClass> $rows */
        $rows = $this->db->table($parts, 'parts')->orderBy('what')->orderBy('position')->orderBy('ref')->get()->all();
        $of = static fn (string $what): array => array_values(array_filter($rows, static fn (stdClass $part): bool => $part->what === $what));

        return [
            'id' => $id,
            'title' => (string) $row->title,
            'slug' => (string) $row->slug,
            'otherSlug' => Rows::text($row->other_slug),
            'body' => Rows::decode($row->body),
            'seoTitle' => Rows::text($row->seo_title),
            'seoDescription' => Rows::text($row->seo_description),
            'shareMediaId' => Rows::text($row->share),
            'publishedAt' => Rows::moment($row->published_at),
            'summary' => Rows::text($row->summary ?? null),
            'coverMediaId' => Rows::text($row->cover_media_id ?? null),
            'coverAlt' => Rows::text($row->cover_alt ?? null),
            'city' => Rows::text($row->city ?? null),
            'clientName' => Rows::text($row->client_name ?? null),
            'clientLogoMediaId' => Rows::text($row->client_logo_media ?? null),
            'clientLink' => Rows::text($row->client_link ?? null),
            'category' => Rows::text($row->category_slug ?? null) === null ? null : ['name' => (string) $row->category_name, 'slug' => (string) $row->category_slug],
            'images' => array_map(static fn (stdClass $image): array => ['ref' => (int) $image->ref, 'mediaId' => strtolower((string) $image->id), 'alt' => Rows::text($image->alt)], $of('image')),
            'products' => array_map(static fn (stdClass $product): string => strtolower((string) $product->id), $of('product')),
            'photos' => array_map(static fn (stdClass $photo): string => strtolower((string) $photo->id), $of('photo')),
            // A video's id keeps its case: YouTube's ids are not lower-cased.
            'videos' => array_map(static fn (stdClass $video): array => ['id' => (string) $video->id, 'title' => Rows::text($video->alt)], $of('video')),
            'partner' => Rows::text($row->partner_slug ?? null) === null ? null : ['slug' => (string) $row->partner_slug, 'name' => (string) $row->partner_name],
            'place' => $kind === DocumentKind::Partner ? self::place($row) : null,
            'categories' => array_map(static fn (stdClass $category): string => strtolower((string) $category->id), $of('category')),
        ];
    }

    /**
     * A partner's own facts as its page shows them (changes-2026-12.md §2.3).
     *
     * @return array{kind: string, logoMediaId: string|null, country: string|null, address: string|null, hours: string|null, latitude: string|null, longitude: string|null, phones: list<string>, website: string|null}
     */
    private static function place(stdClass $row): array
    {
        $phones = json_decode((string) $row->phones, true);

        return [
            'kind' => (string) $row->kind,
            'logoMediaId' => Rows::text($row->logo_media),
            'country' => Rows::text($row->country),
            'address' => Rows::text($row->address),
            'hours' => Rows::text($row->hours),
            'latitude' => $row->latitude === null ? null : self::number((string) $row->latitude),
            'longitude' => $row->longitude === null ? null : self::number((string) $row->longitude),
            'phones' => array_values(array_filter(is_array($phones) ? $phones : [], is_string(...))),
            'website' => Rows::text($row->website),
        ];
    }

    /** A kept coordinate with no trailing zeros: 24.713600 reads 24.7136. */
    private static function number(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }

    public function policy(string $storeId, string $locale, string $slug, bool $images = true): ?array
    {
        $locale = self::locale($locale);
        $other = $locale === 'ar' ? 'en' : 'ar';
        // A policy serves a list of stores: it answers in this one only while it serves it (flags-2026-11.md S3.1).
        $row = $this->db->table('content.policies as p')
            ->join('content.policy_stores as s', static fn (JoinClause $store) => $store->on('s.policy_id', '=', 'p.id')->where('s.store_id', strtolower($storeId)))
            ->join('content.policy_translations as t', static fn (JoinClause $text) => $text->on('t.policy_id', '=', 'p.id')->where('t.locale', $locale))
            ->leftJoin('content.policy_translations as o', static fn (JoinClause $text) => $text->on('o.policy_id', '=', 'p.id')->where('o.locale', $other))
            ->leftJoin('content.policy_versions as v', static fn (JoinClause $version) => $version->on('v.policy_id', '=', 'p.id')->on('v.number', '=', 'p.text_version'))
            ->where('t.slug', $slug)->where('p.status', 'PUBLISHED')
            ->first(['p.id', 'p.kind', 'p.text_version', "p.share_media_{$locale} as share", 't.title', 't.slug', 't.body', 't.seo_title', 't.seo_description', 'o.slug as other_slug', 'v.published_at as updated']);

        if (! $row instanceof stdClass) {
            return null;
        }

        $id = strtolower((string) $row->id);
        /** @var list<stdClass> $files */
        $files = $images ? $this->db->table('content.policy_images')->selectRaw('ref, media_id::text AS id, alt')
            ->where('policy_id', $id)->where('locale', $locale)->orderBy('ref')->get()->all() : [];

        return [
            'id' => $id,
            'kind' => (string) $row->kind,
            'title' => (string) $row->title,
            'slug' => (string) $row->slug,
            'otherSlug' => Rows::text($row->other_slug),
            'body' => Rows::decode($row->body),
            'seoTitle' => Rows::text($row->seo_title),
            'seoDescription' => Rows::text($row->seo_description),
            'shareMediaId' => Rows::text($row->share),
            'version' => (int) $row->text_version,
            'updatedAt' => Rows::moment($row->updated),
            'images' => array_map(static fn (stdClass $image): array => ['ref' => (int) $image->ref, 'mediaId' => strtolower((string) $image->id), 'alt' => Rows::text($image->alt)], $files),
        ];
    }

    public function policyVersion(string $policyId, int $number, string $locale): ?array
    {
        $locale = self::locale($locale);
        // The kept text and its body's files in this language, in one read.
        /** @var list<stdClass> $rows */
        $rows = $this->db->table('content.policy_versions as v')
            ->leftJoin('content.policy_version_images as i', static fn (JoinClause $image) => $image
                ->on('i.policy_id', '=', 'v.policy_id')->on('i.number', '=', 'v.number')->where('i.locale', $locale))
            ->where('v.policy_id', strtolower($policyId))->where('v.number', $number)
            ->select(["v.title_{$locale} as title", "v.body_{$locale} as body", 'v.published_at', 'i.ref'])
            ->selectRaw('i.media_id::text AS media')
            ->addSelect('i.alt')
            ->orderBy('i.ref')
            ->get()->all();

        if ($rows === []) {
            return null;
        }

        return [
            'title' => (string) $rows[0]->title,
            'body' => Rows::decode($rows[0]->body),
            'publishedAt' => Rows::moment($rows[0]->published_at),
            'images' => array_values(array_map(static fn (stdClass $image): array => ['ref' => (int) $image->ref, 'mediaId' => strtolower((string) $image->media), 'alt' => Rows::text($image->alt)], array_filter($rows, static fn (stdClass $row): bool => $row->ref !== null))),
        ];
    }

    public function policyPeriods(string $storeId, string $policyId, int $number): array
    {
        $rows = $this->db->table('content.policy_periods')
            ->where('store_id', strtolower($storeId))
            ->where('policy_id', strtolower($policyId))
            ->where('number', $number)
            ->orderBy('started_at')
            ->get(['policy_id', 'number', 'slug_ar', 'slug_en', 'started_at', 'ended_at'])
            ->all();

        return self::periods($rows) ?? [];
    }

    public function pastPolicy(string $storeId, string $locale, string $slug, ?int $number, ?string $policyId): ?array
    {
        $locale = self::locale($locale);
        $storeId = strtolower($storeId);
        // Every period in the store of each version that was ever in force here at this address (one read), grouped by
        // version below: one still open is no past text.
        $rows = $this->db->table('content.policy_periods as p')
            ->join('content.policies as o', 'o.id', '=', 'p.policy_id')
            ->where('p.store_id', $storeId)
            ->whereExists(function ($query) use ($locale, $slug, $number, $policyId): void {
                $query->from('content.policy_periods as m')
                    ->whereColumn('m.policy_id', 'p.policy_id')
                    ->whereColumn('m.number', 'p.number')
                    ->whereColumn('m.store_id', 'p.store_id')
                    ->where("m.slug_{$locale}", $slug);

                if ($number !== null) {
                    $query->where('m.number', $number);
                }

                if ($policyId !== null) {
                    $query->where('m.policy_id', strtolower($policyId));
                }
            })
            ->orderBy('p.started_at')
            ->get(['p.policy_id', 'p.number', 'p.slug_ar', 'p.slug_en', 'p.started_at', 'p.ended_at', 'o.kind'])
            ->all();
        $groups = [];

        foreach ($rows as $row) {
            /** @var stdClass $row */
            $groups[strtolower((string) $row->policy_id).':'.(int) $row->number][] = $row;
        }

        $latest = null;

        foreach ($groups as $group) {
            $periods = self::periods($group);

            // The last one to stop being in force at this address.
            if ($periods !== null && $periods !== [] && ($latest === null || $periods[count($periods) - 1]['until'] > $latest['periods'][count($latest['periods']) - 1]['until'])) {
                $latest = ['id' => strtolower((string) $group[0]->policy_id), 'kind' => (string) $group[0]->kind, 'number' => (int) $group[0]->number, 'periods' => $periods];
            }
        }

        return $latest;
    }

    /**
     * One version's periods in one store, ended; null when one is still open (the version is still in force there).
     *
     * @param  array<int, stdClass>  $rows  in start order
     * @return list<array{from: DateTimeImmutable, until: DateTimeImmutable, slugAr: string, slugEn: string}>|null
     */
    private static function periods(array $rows): ?array
    {
        $periods = [];

        foreach ($rows as $row) {
            $from = Rows::moment($row->started_at) ?? throw new \LogicException('A period with no start.');
            $until = Rows::moment($row->ended_at);

            if ($until === null) {
                return null;
            }

            $periods[] = ['from' => $from, 'until' => $until, 'slugAr' => (string) $row->slug_ar, 'slugEn' => (string) $row->slug_en];
        }

        return $periods;
    }

    public function currentPolicySlug(string $storeId, string $policyId, string $locale): ?string
    {
        $slug = $this->db->table('content.policies as p')
            ->join('content.policy_stores as s', static fn (JoinClause $store) => $store->on('s.policy_id', '=', 'p.id')->where('s.store_id', strtolower($storeId)))
            ->join('content.policy_translations as t', static fn (JoinClause $text) => $text->on('t.policy_id', '=', 'p.id')->where('t.locale', self::locale($locale)))
            ->where('p.id', strtolower($policyId))->where('p.status', 'PUBLISHED')
            ->first(['t.slug']);

        return $slug instanceof stdClass ? (string) $slug->slug : null;
    }

    public function currentSlug(DocumentKind $kind, string $itemId, string $locale): ?string
    {
        $tables = DocumentTables::of($kind);

        $slug = $this->db->table("{$tables->items} as i")
            ->join("{$tables->texts} as t", static fn (JoinClause $text) => $text->on("t.{$tables->owner}", '=', 'i.id')->where('t.locale', self::locale($locale)))
            ->where('i.id', strtolower($itemId))->where('i.status', 'PUBLISHED')
            ->first(['t.slug']);

        return $slug instanceof stdClass ? (string) $slug->slug : null;
    }

    public function posts(string $storeId, string $locale, ?string $categoryId, ?array $after, int $limit): array
    {
        $locale = self::locale($locale);

        $query = $this->db->table('content.blog_posts as p')
            ->join('content.blog_post_translations as t', static fn (JoinClause $text) => $text->on('t.post_id', '=', 'p.id')->where('t.locale', $locale))
            ->leftJoin('content.blog_categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.store_id', strtolower($storeId))->where('p.status', 'PUBLISHED');

        if ($categoryId !== null) {
            $query->where('p.category_id', strtolower($categoryId));
        }

        if ($after !== null) {
            $query->whereRowValues(['p.published_at', 'p.id'], '<', [$after[0], strtolower($after[1])]);
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('p.published_at')->orderByDesc('p.id')->limit($limit)
            ->get(['p.id', 'p.published_at', 'p.cover_media_id', 't.title', 't.slug', 't.summary', 't.cover_alt', "c.name_{$locale} as category"])->all();

        return array_map(static fn (stdClass $row): array => [
            'id' => strtolower((string) $row->id),
            'title' => (string) $row->title,
            'slug' => (string) $row->slug,
            'summary' => Rows::text($row->summary),
            'coverMediaId' => Rows::text($row->cover_media_id),
            'coverAlt' => Rows::text($row->cover_alt),
            'publishedAt' => Rows::moment($row->published_at) ?? throw new \LogicException('A published post has its moment.'),
            'category' => Rows::text($row->category),
        ], $rows);
    }

    public function projects(string $storeId, string $locale, ?array $after, int $limit): array
    {
        $query = $this->db->table('content.projects as p')
            ->join('content.project_translations as t', static fn (JoinClause $text) => $text->on('t.project_id', '=', 'p.id')->where('t.locale', self::locale($locale)))
            ->where('p.store_id', strtolower($storeId))->where('p.status', 'PUBLISHED');

        if ($after !== null) {
            $query->whereRowValues(['p.published_at', 'p.id'], '<', [$after[0], strtolower($after[1])]);
        }

        /** @var list<stdClass> $rows */
        $rows = $query->select(['p.id', 'p.published_at', 't.title', 't.slug', 't.city', 't.client_name'])
            ->selectSub($this->db->table('content.project_photos as ph')->select('ph.media_id')->whereColumn('ph.project_id', 'p.id')->orderBy('ph.position')->limit(1), 'photo')
            ->orderByDesc('p.published_at')->orderByDesc('p.id')
            ->limit($limit)
            ->get()->all();

        return array_map(static fn (stdClass $row): array => [
            'id' => strtolower((string) $row->id),
            'title' => (string) $row->title,
            'slug' => (string) $row->slug,
            'city' => Rows::text($row->city),
            'clientName' => Rows::text($row->client_name),
            'photoMediaId' => Rows::text($row->photo),
            'publishedAt' => Rows::moment($row->published_at) ?? throw new \LogicException('A published project has its moment.'),
        ], $rows);
    }

    public function blogCategories(string $storeId): array
    {
        /** @var list<stdClass> $rows */
        $rows = $this->db->table('content.blog_categories as c')
            ->where('c.store_id', strtolower($storeId))
            ->whereExists(fn (Builder $posts) => $posts->from('content.blog_posts as p')->whereColumn('p.category_id', 'c.id')->where('p.status', 'PUBLISHED'))
            ->orderBy('c.position')->orderBy('c.id')
            ->get(['c.id', 'c.name_ar', 'c.name_en', 'c.slug_ar', 'c.slug_en'])->all();

        return array_map(static fn (stdClass $row): array => [
            'id' => strtolower((string) $row->id),
            'name_ar' => (string) $row->name_ar,
            'name_en' => (string) $row->name_en,
            'slug_ar' => (string) $row->slug_ar,
            'slug_en' => (string) $row->slug_en,
        ], $rows);
    }

    public function partners(string $storeId, string $locale): array
    {
        $locale = self::locale($locale);

        /** @var list<stdClass> $rows */
        $rows = $this->db->table('content.partners as p')
            ->join('content.partner_translations as t', static fn (JoinClause $text) => $text->on('t.partner_id', '=', 'p.id')->where('t.locale', $locale))
            ->where('p.store_id', strtolower($storeId))->where('p.status', 'PUBLISHED')
            ->orderBy('p.strip_position')->orderBy('p.id')
            ->get(['p.id', 'p.kind', 'p.logo_media', 't.title', 't.slug', 't.city', 't.country'])->all();

        return array_map(static fn (stdClass $row): array => [
            'id' => strtolower((string) $row->id),
            'kind' => (string) $row->kind,
            'name' => (string) $row->title,
            'slug' => (string) $row->slug,
            'city' => Rows::text($row->city),
            'country' => Rows::text($row->country),
            'logoMediaId' => Rows::text($row->logo_media),
        ], $rows);
    }

    public function anyPublished(DocumentKind $kind, string $storeId): bool
    {
        return $this->db->table(DocumentTables::of($kind)->items)->where('store_id', strtolower($storeId))->where('status', 'PUBLISHED')->exists();
    }

    public function run(string $storeId, string $locale, string $slug): ?array
    {
        $locale = self::locale($locale);
        $other = $locale === 'ar' ? 'en' : 'ar';

        $row = $this->db->table('content.campaign_runs as r')->join('content.campaigns as c', 'c.id', '=', 'r.campaign_id')
            ->select(['r.id', 'r.state', 'r.ends_at', "r.slug_{$locale} as slug", "r.slug_{$other} as other_slug", "c.name_{$locale} as name", 'c.name_ar'])
            ->selectRaw("r.slug_{$locale} IS DISTINCT FROM ? AS in_other", [$slug])
            ->where('r.store_id', strtolower($storeId))
            ->where(static fn (Builder $either) => $either->where("r.slug_{$locale}", $slug)->orWhere("r.slug_{$other}", $slug))
            ->orderByRaw("(r.slug_{$locale} = ?) DESC", [$slug])
            ->first();

        if (! $row instanceof stdClass) {
            return null;
        }

        return [
            'id' => strtolower((string) $row->id),
            'state' => (string) $row->state,
            'endsAt' => Rows::moment($row->ends_at) ?? throw new \LogicException('A run has its end.'),
            'name' => Rows::text($row->name) ?? (string) $row->name_ar,
            'slug' => Rows::text($row->slug),
            'otherSlug' => Rows::text($row->other_slug),
            'inOtherLanguage' => (bool) $row->in_other,
        ];
    }

    /** @return 'ar'|'en' */
    private static function locale(string $locale): string
    {
        return $locale === 'en' ? 'en' : 'ar';
    }
}
