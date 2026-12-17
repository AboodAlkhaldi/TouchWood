<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Catalog\Application\Query\Shop\CardLabel;
use Modules\Catalog\Application\Query\Shop\CardPage;
use Modules\Catalog\Application\Query\Shop\CardPrice;
use Modules\Catalog\Application\Query\Shop\CardRating;
use Modules\Catalog\Application\Query\Shop\CategoryFilters;
use Modules\Catalog\Application\Query\Shop\Cursor;
use Modules\Catalog\Application\Query\Shop\FilterChoice;
use Modules\Catalog\Application\Query\Shop\FilterGroup;
use Modules\Catalog\Application\Query\Shop\ProductCard;
use Modules\Catalog\Application\Query\Shop\SearchCursor;
use Modules\Catalog\Application\Query\Shop\SearchResults;
use Modules\Catalog\Application\Query\Shop\SellingTerms;
use Modules\Catalog\Application\Query\Shop\ShopChoice;
use Modules\Catalog\Application\Query\Shop\ShopChoiceValue;
use Modules\Catalog\Application\Query\Shop\ShopFilters;
use Modules\Catalog\Application\Query\Shop\ShopLink;
use Modules\Catalog\Application\Query\Shop\ShopReader;
use Modules\Catalog\Application\Query\Shop\ShopVariant;
use Modules\Catalog\Application\Query\Shop\ShopWarranty;
use Modules\Catalog\Application\Query\Shop\VariantChoice;
use Modules\Catalog\Application\Query\Shop\VariantDetail;
use Modules\Catalog\Application\Search\SearchTerms;
use Modules\Platform\Public\Enums\ShopperKind;
use Shared\Infrastructure\Persistence\Ulids;
use stdClass;

/**
 * The shopper's reads, from the listing (catalog.md §5.4): a grid is one indexed query on it, its
 * cards' labels read in the same query. Ids from a request that are not ULIDs find nothing without
 * asking the database. Names come in the page's language — `ar` or `en`, nothing else is ever
 * written into a column name here. Who is looking narrows every read in the same query, from the
 * row's own columns (amendment 14): it costs no query of its own.
 */
final readonly class DatabaseShopReader implements ShopReader
{
    private const string LISTING = 'catalog.listing';

    /** @var array<string, array{string, string}> table and owner column, by kind */
    private const array SLUGS = [
        'product' => ['catalog.product_slugs', 'product_id'],
        'category' => ['catalog.category_slugs', 'category_id'],
        'brand' => ['catalog.brand_slugs', 'brand_id'],
    ];

    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function sellsWholesale(string $storeId): bool
    {
        return $this->db->table(self::LISTING)->where('store_id', $storeId)->whereNotNull('wholesale_from_minor')->exists();
    }

    public function menu(string $storeId, ?string $baseStoreId, string $locale, ShopperKind $viewer): array
    {
        $name = self::column('name', $locale);

        // How many products each category's page lists for this viewer, below it included (a listing row is one product
        // in a store and language): counted in the same read, so the drawer's counts cost no query (amendment 46(a)).
        $listed = $this->db->table(self::LISTING)
            ->selectRaw('unnest(category_path) AS id, count(*) AS products')
            ->where('store_id', $storeId)->where('locale', $locale)->where('in_category_pages', true)->where('orderable', true)->whereRaw(self::seenBy($viewer))
            ->groupByRaw('1');
        $rows = $this->db->table('catalog.categories as c')
            ->joinSub($listed, 'l', 'l.id', '=', 'c.id')
            ->join('catalog.category_slugs as s', static function ($join) use ($locale): void {
                $join->on('s.category_id', '=', 'c.id')->where('s.locale', $locale)->where('s.is_current', true);
            })
            ->leftJoin('catalog.store_category_ranks as r', static function ($join) use ($storeId): void {
                $join->where('r.store_id', $storeId)->on('r.category_id', '=', 'c.id');
            })
            ->leftJoin('catalog.store_category_ranks as b', static function ($join) use ($baseStoreId): void {
                $join->where('b.store_id', $baseStoreId)->on('b.category_id', '=', 'c.id');
            })
            ->where('c.is_active', true)
            ->orderByRaw('COALESCE(r.rank, b.rank) NULLS LAST')->orderBy("c.{$name}")->orderBy('c.id')
            ->get(['c.id', 'c.parent_id', "c.{$name} as name", 's.slug', 'c.image_media_id', 'l.products'])
            ->all();

        return array_values(array_map(static fn (stdClass $row): array => [
            'id' => (string) $row->id,
            'parent_id' => $row->parent_id === null ? null : (string) $row->parent_id,
            'name' => (string) $row->name,
            'slug' => (string) $row->slug,
            'image_media_id' => $row->image_media_id === null ? null : (string) $row->image_media_id,
            'products' => (int) $row->products,
        ], $rows));
    }

    public function banners(string $storeId): array
    {
        $columns = ['banner_has_words', 'banner_photo_media_id', 'banner_art_ar_media_id', 'banner_art_en_media_id'];
        $own = $this->db->table('catalog.categories')->selectRaw('CAST(id AS varchar) AS owner')->addSelect($columns)
            ->selectRaw('banner_line_ar, banner_line_en')
            ->where(static fn ($query) => $query->whereNotNull('banner_photo_media_id')->orWhereNotNull('banner_art_ar_media_id'));
        $store = $this->db->table('catalog.store_category_banners')->selectRaw("CAST('' AS varchar) AS owner")->addSelect($columns)
            ->selectRaw('CAST(NULL AS varchar) AS banner_line_ar, CAST(NULL AS varchar) AS banner_line_en')
            ->where('store_id', $storeId);

        return array_values(array_map(static fn (stdClass $row): array => [
            'owner' => (string) $row->owner,
            'has_words' => (bool) $row->banner_has_words,
            'photo' => $row->banner_photo_media_id === null ? null : (string) $row->banner_photo_media_id,
            'art_ar' => $row->banner_art_ar_media_id === null ? null : (string) $row->banner_art_ar_media_id,
            'art_en' => $row->banner_art_en_media_id === null ? null : (string) $row->banner_art_en_media_id,
            'line_ar' => $row->banner_line_ar === null ? null : (string) $row->banner_line_ar,
            'line_en' => $row->banner_line_en === null ? null : (string) $row->banner_line_en,
        ], $own->unionAll($store)->get()->all()));
    }

    public function slugOwner(string $kind, string $locale, string $slug): ?array
    {
        [$table, $owner] = self::SLUGS[$kind];

        $row = $this->db->table("{$table} as t")
            ->join("{$table} as now", static function ($join) use ($owner): void {
                $join->on("now.{$owner}", '=', "t.{$owner}")->on('now.locale', '=', 't.locale')->where('now.is_current', true);
            })
            ->where('t.locale', $locale)
            ->where('t.slug', $slug)
            ->first(["t.{$owner} as id", 'now.slug']);

        return $row instanceof stdClass ? ['id' => (string) $row->id, 'slug' => (string) $row->slug] : null;
    }

    public function slugOwnerInOtherLanguage(string $kind, string $locale, string $slug): ?array
    {
        [$table, $owner] = self::SLUGS[$kind];

        $row = $this->db->table("{$table} as t")
            ->join("{$table} as now", static function ($join) use ($owner, $locale): void {
                $join->on("now.{$owner}", '=', "t.{$owner}")->where('now.locale', '=', $locale)->where('now.is_current', true);
            })
            ->where('t.locale', self::other($locale))
            ->where('t.slug', $slug)
            ->first(["t.{$owner} as id", 'now.slug']);

        return $row instanceof stdClass ? ['id' => (string) $row->id, 'slug' => (string) $row->slug] : null;
    }

    public function categoryHead(string $storeId, string $locale, ShopperKind $viewer, string $slug, ShopFilters $filters): ?array
    {
        $name = self::column('name', $locale);
        $sideOf = "CASE s.side WHEN 'retail' THEN base.sells_retail ELSE base.sells_wholesale END";
        $brands = self::ulids($filters->brands);
        $values = self::ulids($filters->values);

        // Who holds the slug; what the page lists for this viewer; the shopper's choices the page still
        // offers (a brand listed here, an active value of an active attribute held here, a side something
        // here is sold on); then each row with the attributes picked whose values it holds none of - it
        // counts under a value of one of them only when that one is all it misses (several values of one
        // attribute show any of them; two attributes, both).
        $rows = $this->db->select(
            "WITH head AS (SELECT t.category_id AS id, now.slug, other.slug AS other_slug, c.{$name} AS name, c.".self::column('description', $locale).' AS description'
            .' FROM catalog.category_slugs t'
            .' JOIN catalog.category_slugs now ON now.category_id = t.category_id AND now.locale = t.locale AND now.is_current'
            .' JOIN catalog.categories c ON c.id = t.category_id'
            .' LEFT JOIN catalog.category_slugs other ON other.category_id = t.category_id AND other.locale = ? AND other.is_current'
            .' WHERE t.locale = ? AND t.slug = ?),'
            .' listed AS (SELECT l.brand_id, l.value_ids, l.sells_retail, l.sells_wholesale FROM '.self::LISTING.' l, head'
            .' WHERE l.store_id = ? AND l.locale = ? AND l.orderable AND '.self::seenBy($viewer, 'l.')
            .' AND l.in_category_pages AND l.category_path @> ARRAY[head.id::text]),'
            .' brands AS (SELECT DISTINCT brand_id FROM listed WHERE '.self::among('brand_id', $brands).'),'
            .' chosen AS (SELECT av.id::text AS value_id, av.attribute_id::text AS attribute_id FROM catalog.attribute_values av'
            .' JOIN catalog.attributes a ON a.id = av.attribute_id WHERE '.self::among('av.id', $values).' AND av.is_active AND a.is_active'
            .' AND EXISTS (SELECT 1 FROM listed WHERE av.id::text = ANY(listed.value_ids))),'
            .' side AS (SELECT ?::text AS side WHERE (?::text = \'retail\' AND EXISTS (SELECT 1 FROM listed WHERE sells_retail))'
            .' OR (?::text = \'wholesale\' AND EXISTS (SELECT 1 FROM listed WHERE sells_wholesale))),'
            .' base AS (SELECT listed.*,'
            .' ARRAY(SELECT DISTINCT c.attribute_id FROM chosen c WHERE NOT EXISTS (SELECT 1 FROM chosen d WHERE d.attribute_id = c.attribute_id AND d.value_id = ANY(listed.value_ids))) AS missed,'
            .' (NOT EXISTS (SELECT 1 FROM brands) OR listed.brand_id IN (SELECT brand_id FROM brands)) AS by_brand,'
            ." CASE (SELECT side FROM side) WHEN 'retail' THEN listed.sells_retail WHEN 'wholesale' THEN listed.sells_wholesale ELSE true END AS by_side"
            .' FROM listed)'
            // The head's spare columns carry its description and how many products the choices show (shop-design.md §5.1).
            ." SELECT 'head' AS kind, head.id::text AS id, head.name AS name, head.other_slug::text AS swatch, head.slug::text AS group_id, head.description::text AS group_name,"
            // The head's spare column carries whether the store's lists show ratings (amendment 25), so
            // the page reads it in this same query (P21).
            .' (EXISTS (SELECT 1 FROM listed))::int AS found,'
            .' (COALESCE((SELECT d.shown FROM catalog.store_rating_display d WHERE d.store_id = ?), true))::int AS group_position,'
            .' (SELECT count(*) FROM base WHERE base.by_brand AND base.by_side AND cardinality(base.missed) = 0)::int AS position FROM head'
            ." UNION ALL SELECT 'brand', b.id::text, b.{$name}, NULL, NULL, NULL,"
            .' count(*) FILTER (WHERE base.by_side AND cardinality(base.missed) = 0), b.position, b.position'
            .' FROM base JOIN catalog.brands b ON b.id = base.brand_id GROUP BY b.id'
            ." UNION ALL SELECT 'value', av.id::text, av.{$name}, av.swatch, a.id::text, a.{$name},"
            .' count(*) FILTER (WHERE base.by_brand AND base.by_side AND (cardinality(base.missed) = 0 OR base.missed = ARRAY[a.id::text])), a.position, av.position'
            .' FROM base CROSS JOIN LATERAL unnest(base.value_ids) AS v(id)'
            .' JOIN catalog.attribute_values av ON av.id = v.id::bpchar JOIN catalog.attributes a ON a.id = av.attribute_id'
            .' WHERE av.is_active AND a.is_active GROUP BY av.id, a.id'
            ." UNION ALL SELECT 'side', s.side, s.side, NULL, NULL, NULL,"
            ." count(*) FILTER (WHERE base.by_brand AND cardinality(base.missed) = 0 AND {$sideOf}), 0, s.position"
            ." FROM base CROSS JOIN (VALUES ('retail', 1), ('wholesale', 2)) AS s(side, position)"
            // Retail or Wholesale is a company's and a guest's to pick (P14): an individual buys retail only.
            .' WHERE '.($viewer === ShopperKind::Individual ? 'false' : 'true')." AND {$sideOf} GROUP BY s.side, s.position"
            .' ORDER BY 1, 8, 5, 9, 2',
            [
                self::other($locale), $locale, $slug, $storeId, $locale, ...$brands, ...$values,
                $filters->side, $filters->side, $filters->side, $storeId,
            ],
        );

        $head = null;
        $brandChoices = [];
        $sides = [];
        $names = [];
        $values = [];

        foreach ($rows as $row) {
            $choice = new FilterChoice((string) $row->id, (string) $row->name, $row->swatch === null ? null : (string) $row->swatch, (int) $row->found);

            if ($row->kind === 'head') {
                $head = $row;
            } elseif ($row->kind === 'brand') {
                $brandChoices[] = $choice;
            } elseif ($row->kind === 'side') {
                $sides[] = $choice;
            } else {
                $names[(string) $row->group_id] = (string) $row->group_name;
                $values[(string) $row->group_id][] = $choice;
            }
        }

        return $head instanceof stdClass ? [
            'id' => (string) $head->id,
            'slug' => (string) $head->group_id,
            'other_slug' => $head->swatch === null ? null : (string) $head->swatch,
            'name' => (string) $head->name,
            'lists' => (int) $head->found === 1,
            'ratings_shown' => (int) $head->group_position === 1,
            'description' => $head->group_name === null || $head->group_name === '' ? null : (string) $head->group_name,
            'total' => (int) $head->position,
            'filters' => new CategoryFilters(
                $brandChoices,
                array_map(static fn (string $id, string $name): FilterGroup => new FilterGroup($id, $name, $values[$id]), array_keys($names), $names),
                $sides,
            ),
        ] : null;
    }

    public function categoryTrail(string $locale, string $categoryId, bool $andItself = false): array
    {
        $categories = [];
        $parents = [];

        // The whole tree, a few hundred rows, walked up here: asked only of a page whose category left the menu.
        foreach ($this->db->table('catalog.categories as c')
            ->leftJoin('catalog.category_slugs as s', static function ($join) use ($locale): void {
                $join->on('s.category_id', '=', 'c.id')->where('s.locale', $locale)->where('s.is_current', true);
            })
            ->get(['c.id', 'c.parent_id', 'c.'.self::column('name', $locale).' as name', 's.slug']) as $row) {
            $categories[(string) $row->id] = $row;
            $parents[(string) $row->id] = $row->parent_id === null ? null : (string) $row->parent_id;
        }

        $trail = CategoryAncestors::of($parents, $categoryId);

        if (! $andItself) {
            array_pop($trail);
        }

        $links = [];

        foreach ($trail as $id) {
            if ($categories[$id]->slug !== null) {
                $links[] = new ShopLink((string) $categories[$id]->name, (string) $categories[$id]->slug, $id);
            }
        }

        return $links;
    }

    public function brandHead(string $locale, string $slug): ?array
    {
        $row = $this->db->table('catalog.brand_slugs as t')
            ->join('catalog.brand_slugs as now', static function ($join): void {
                $join->on('now.brand_id', '=', 't.brand_id')->on('now.locale', '=', 't.locale')->where('now.is_current', true);
            })
            ->join('catalog.brands as b', 'b.id', '=', 't.brand_id')
            ->leftJoin('catalog.brand_slugs as other', static function ($join) use ($locale): void {
                $join->on('other.brand_id', '=', 't.brand_id')->where('other.locale', self::other($locale))->where('other.is_current', true);
            })
            ->where('t.locale', $locale)
            ->where('t.slug', $slug)
            ->first([
                't.brand_id as id', 'now.slug', 'other.slug as other_slug', 'b.'.self::column('name', $locale).' as name', 'b.is_active', 'b.logo_media_id',
                'b.'.self::column('description', $locale).' as description',
            ]);

        return $row instanceof stdClass ? [
            'id' => (string) $row->id,
            'slug' => (string) $row->slug,
            'other_slug' => $row->other_slug === null ? null : (string) $row->other_slug,
            'name' => (string) $row->name,
            'is_active' => (bool) $row->is_active,
            'logo_media_id' => $row->logo_media_id === null ? null : (string) $row->logo_media_id,
            'description' => self::json($row->description),
        ] : null;
    }

    public function categoryCards(string $storeId, string $locale, ShopperKind $viewer, string $categoryId, ShopFilters $filters, ?Cursor $after, int $limit): CardPage
    {
        $query = $this->inCategoryPages($storeId, $locale, $viewer, $categoryId);
        $brands = self::ulids($filters->brands);
        $values = self::ulids($filters->values);

        // Every brand, a secondary one included (amendment 5(k)); the shopper's filters narrow it:
        // any of the brands picked, and, for each attribute picked, any of its values (P14).
        if ($brands !== []) {
            $query->whereIn('brand_id', $brands);
        }

        if ($values !== []) {
            $query->whereNotExists(static fn (Builder $picked): Builder => $picked->selectRaw('1')->from('catalog.attribute_values as c')->whereIn('c.id', $values)
                ->whereNotExists(static fn (Builder $held): Builder => $held->selectRaw('1')->from('catalog.attribute_values as d')->whereIn('d.id', $values)
                    ->whereColumn('d.attribute_id', 'c.attribute_id')->whereRaw('d.id::text = ANY(value_ids)')));
        }

        if ($filters->side !== null) {
            $query->where($filters->side === ShopFilters::WHOLESALE ? 'sells_wholesale' : 'sells_retail', true);
        }

        return $this->page($storeId, $query, $locale, $viewer, $after, $limit, $filters->sort);
    }

    public function brandCards(string $storeId, string $locale, ShopperKind $viewer, string $brandId, ?Cursor $after, int $limit): CardPage
    {
        return $this->page($storeId, $this->listed($storeId, $locale, $viewer)->where('brand_id', $brandId), $locale, $viewer, $after, $limit, ShopFilters::BEST_SELLING);
    }

    public function cardsOf(string $storeId, string $locale, ShopperKind $viewer, array $productIds): array
    {
        $ids = self::ulids($productIds);

        if ($ids === []) {
            return [];
        }

        $cards = [];

        foreach ($this->cards($this->listed($storeId, $locale, $viewer)->whereIn('product_id', $ids)->get()->all(), $viewer) as $card) {
            $cards[$card->productId] = $card;
        }

        return array_values(array_filter(array_map(static fn (string $id): ?ProductCard => $cards[$id] ?? null, $ids)));
    }

    public function cardsAmong(string $storeId, string $locale, ShopperKind $viewer, array $productIds, ?string $after, int $limit): array
    {
        $ids = self::ulids($productIds);

        if ($ids === []) {
            return [];
        }

        // One read however many are asked: the store's listing for this viewer narrows them, in id order.
        $query = $this->listed($storeId, $locale, $viewer)->whereIn('product_id', $ids);

        if ($after !== null && Ulids::valid($after)) {
            $query->where('product_id', '>', strtolower($after));
        }

        return $this->cards($query->orderBy('product_id')->limit($limit)->get()->all(), $viewer);
    }

    public function cardsSharing(string $storeId, string $locale, ShopperKind $viewer, string $column, string $value, string $brandId, array $except, int $limit): array
    {
        $query = $this->listed($storeId, $locale, $viewer)
            ->where($column === 'brand_id' ? 'brand_id' : 'category_id', $value)
            ->where(static fn (Builder $brand): Builder => $brand->where('brand_visible_by_default', true)->orWhere('brand_id', $brandId));

        if ($except !== []) {
            $query->whereNotIn('product_id', $except);
        }

        return $this->cards(self::ordered($query)->limit($limit)->get()->all(), $viewer);
    }

    public function bestSelling(string $storeId, string $locale, ShopperKind $viewer, int $limit): array
    {
        return $this->cards(self::ordered($this->listed($storeId, $locale, $viewer)->where('brand_visible_by_default', true))->limit($limit)->get()->all(), $viewer);
    }

    public function product(string $productId, string $locale): ?array
    {
        if (! Ulids::valid($productId)) {
            return null;
        }

        $name = self::column('name', $locale);
        $row = $this->db->table('catalog.products as p')
            ->join('catalog.brands as b', 'b.id', '=', 'p.brand_id')
            ->leftJoin('catalog.brand_slugs as bs', static function ($join) use ($locale): void {
                $join->on('bs.brand_id', '=', 'b.id')->where('bs.locale', $locale)->where('bs.is_current', true);
            })
            ->leftJoin('catalog.warranties as w', 'w.id', '=', 'p.warranty_id')
            ->leftJoin('catalog.product_slugs as os', static function ($join) use ($locale): void {
                $join->on('os.product_id', '=', 'p.id')->where('os.locale', self::other($locale))->where('os.is_current', true);
            })
            ->where('p.id', strtolower($productId))
            ->first([
                'p.stage', 'p.archived_from', 'p.unit', "p.{$name} as name", 'p.'.self::column('description', $locale).' as description', 'p.brand_id', 'p.category_id',
                "b.{$name} as brand_name", 'b.is_active as brand_active', 'bs.slug as brand_slug',
                'w.id as warranty_id', "w.{$name} as warranty_name", 'w.period_months', 'w.'.self::column('terms', $locale).' as warranty_terms',
                'os.slug as other_slug',
            ]);

        if (! $row instanceof stdClass) {
            return null;
        }

        return [
            'stage' => (string) $row->stage,
            // Its unit of sale, beside the price (shop-design.md §10.1).
            'unit' => (string) ($row->unit ?? 'PIECE'),
            'archived_from' => $row->archived_from === null ? null : (string) $row->archived_from,
            'name' => $row->name === null ? null : (string) $row->name,
            'description' => self::json($row->description),
            'brand_id' => (string) $row->brand_id,
            'category_id' => $row->category_id === null ? null : (string) $row->category_id,
            // An inactive brand has no page to link to (amendment 5(m)).
            'brand' => (bool) $row->brand_active && $row->brand_slug !== null ? new ShopLink((string) $row->brand_name, (string) $row->brand_slug) : null,
            'warranty' => $row->warranty_id === null ? null : new ShopWarranty((string) $row->warranty_name, $row->period_months === null ? null : (int) $row->period_months, self::json($row->warranty_terms) ?? []),
            'other_slug' => $row->other_slug === null ? null : (string) $row->other_slug,
        ];
    }

    public function listedFacts(string $storeId, string $locale, ShopperKind $viewer, string $productId): ?array
    {
        $row = $this->listed($storeId, $locale, $viewer)->where('product_id', $productId)->first(['sales_rank', 'listed_at']);

        return $row instanceof stdClass ? [
            'sales_rank' => $row->sales_rank === null ? null : (int) $row->sales_rank,
            // A row written before the column existed has none (filled by catalog:listing:rebuild).
            'listed_at' => ($row->listed_at ?? null) === null ? null : (string) $row->listed_at,
        ] : null;
    }

    public function onlySoldOut(string $storeId, string $locale, ShopperKind $viewer, string $kind, string $id): bool
    {
        if (! Ulids::valid($id)) {
            return false;
        }

        $id = strtolower($id);
        $query = $this->db->table(self::LISTING.' as l')
            ->leftJoin('catalog.store_category_audiences as a', static function ($join): void {
                $join->on('a.store_id', '=', 'l.store_id')->on('a.category_id', '=', 'l.category_id');
            })
            ->where('l.store_id', $storeId)
            ->where('l.locale', $locale);
        $query = match ($kind) {
            'category' => $query->where('l.in_category_pages', true)->whereRaw('l.category_path @> ARRAY[?]::text[]', [$id]),
            'brand' => $query->where('l.brand_id', $id),
            default => $query->where('l.product_id', $id),
        };
        // A row counts only if this viewer would see it were it in stock and priced: its category open to
        // them and, for individuals, a size on sale here sold retail. A row's own `for_individuals` and
        // `sells_retail` cannot say, as they follow what can be ordered now.
        $retail = static fn (Builder $open): Builder => $open->whereRaw('COALESCE(a.for_individuals, true)')
            ->whereExists(static fn (Builder $sizes): Builder => $sizes->selectRaw('1')->from('catalog.store_variants as sv')->join('catalog.variants as v', 'v.id', '=', 'sv.variant_id')
                ->whereColumn('sv.store_id', 'l.store_id')->whereColumn('sv.product_id', 'l.product_id')
                ->where('sv.is_active', true)->where('sv.not_available_now', false)->where('v.is_archived', false)->where('sv.sells_retail', true));

        $seen = match ($viewer) {
            ShopperKind::Individual => $query->where($retail),
            ShopperKind::Company => $query->whereRaw('COALESCE(a.for_companies, true)'),
            ShopperKind::Guest => $query->where(static fn (Builder $either): Builder => $either->whereRaw('COALESCE(a.for_companies, true)')->orWhere($retail)),
        };

        return $seen->exists();
    }

    public function gallery(string $productId, string $locale): array
    {
        $title = $locale === 'en' ? 'title_en' : 'title_ar';
        // The photos and the videos in one read, as the gallery's photos alone were read before the videos came.
        $videos = $this->db->table('catalog.product_videos')->where('product_id', $productId)->select(['position', 'video_id as id', "{$title} as title"])->selectRaw("'video' as what");
        $parts = $this->db->table('catalog.product_photos')->where('product_id', $productId)->select(['position', 'media_id as id'])->selectRaw("NULL as title, 'photo' as what")
            ->unionAll($videos)->orderBy('what')->orderBy('position')->get();
        $gallery = ['photos' => [], 'videos' => []];

        foreach ($parts as $part) {
            /** @var stdClass $part */
            if ($part->what === 'photo') {
                $gallery['photos'][] = (string) $part->id;
            } else {
                $gallery['videos'][] = ['id' => (string) $part->id, 'title' => $part->title === null ? null : (string) $part->title];
            }
        }

        return $gallery;
    }

    public function variantPhotos(array $variantIds): array
    {
        $ids = self::ulids($variantIds);
        $photos = [];

        if ($ids === []) {
            return [];
        }

        foreach ($this->db->table('catalog.variant_photos')->whereIn('variant_id', $ids)->orderBy('variant_id')->orderBy('position')->get(['variant_id', 'media_id']) as $row) {
            $photos[(string) $row->variant_id][] = (string) $row->media_id;
        }

        return $photos;
    }

    public function labels(string $storeId, string $locale, string $productId): array
    {
        return array_values(array_map(
            static fn (stdClass $row): CardLabel => new CardLabel((string) $row->name, (string) $row->tone),
            $this->db->table('catalog.store_product_labels as spl')
                ->join('catalog.labels as l', 'l.id', '=', 'spl.label_id')
                ->where('spl.store_id', $storeId)
                ->where('spl.product_id', $productId)
                ->orderBy('l.position')->orderBy('l.id')
                ->get(['l.'.self::column('name', $locale).' as name', 'l.tone'])
                ->all(),
        ));
    }

    public function sellingTerms(string $storeId, string $productId): ?SellingTerms
    {
        $row = $this->db->table('catalog.store_products')->where('store_id', $storeId)->where('product_id', $productId)
            ->first(['retail_minimum', 'retail_maximum', 'wholesale_minimum', 'wholesale_maximum']);

        return $row instanceof stdClass ? new SellingTerms(
            (int) $row->retail_minimum,
            $row->retail_maximum === null ? null : (int) $row->retail_maximum,
            $row->wholesale_minimum === null ? null : (int) $row->wholesale_minimum,
            $row->wholesale_maximum === null ? null : (int) $row->wholesale_maximum,
        ) : null;
    }

    public function variantsOnSale(string $storeId, string $locale, ShopperKind $viewer, string $productId): array
    {
        $variants = $this->db->table('catalog.store_variants as sv')
            ->join('catalog.store_products as sp', static function ($join): void {
                $join->on('sp.store_id', '=', 'sv.store_id')->on('sp.product_id', '=', 'sv.product_id');
            })
            ->join('catalog.variants as v', 'v.id', '=', 'sv.variant_id')
            ->leftJoin('catalog.store_variant_facts as f', static function ($join): void {
                $join->on('f.store_id', '=', 'sv.store_id')->on('f.variant_id', '=', 'sv.variant_id');
            })
            ->where('sv.store_id', $storeId)
            ->where('sv.product_id', $productId)
            ->where('sv.is_active', true)
            ->where('sv.not_available_now', false)
            ->where('sp.not_available_now', false)
            ->where('v.is_archived', false)
            // Individuals buy retail only (amendment 14(e)): a mixed product shows them its retail sizes.
            ->when($viewer === ShopperKind::Individual, static fn (Builder $retail): Builder => $retail->where('sv.sells_retail', true))
            // A company and a guest see both sides: retail and wholesale (§4.5, §8 #33).
            ->orderBy('v.position')->orderBy('v.id')
            ->get(['sv.variant_id', 'sv.sells_retail', 'sv.sells_wholesale', 'v.weight_grams', 'v.length_mm', 'v.width_mm', 'v.height_mm', 'f.ending_soon', 'f.orderable', 'f.price_minor', 'f.price_before_minor'])
            ->all();

        if ($variants === []) {
            return [];
        }

        $variantIds = array_values(array_map(static fn (stdClass $row): string => (string) $row->variant_id, $variants));
        $name = self::column('name', $locale);
        $choices = [];
        $rows = $this->db->table('catalog.variant_values as vv')
            ->join('catalog.variants as v', 'v.id', '=', 'vv.variant_id')
            ->join('catalog.products as p', 'p.id', '=', 'v.product_id')
            ->join('catalog.attributes as a', 'a.id', '=', 'vv.attribute_id')
            ->join('catalog.attribute_values as av', 'av.id', '=', 'vv.value_id')
            // In the product's own order of its variant attributes (amendment 16(b)): its pickers' order.
            ->leftJoin('catalog.product_attributes as pa', static function ($join): void {
                $join->on('pa.product_id', '=', 'p.id')->on('pa.attribute_id', '=', 'vv.attribute_id');
            })
            ->whereIn('vv.variant_id', $variantIds)
            ->orderBy('pa.position')->orderBy('a.position')->orderBy('a.id')
            ->get(['vv.variant_id', 'a.id as attribute_id', "a.{$name} as attribute", 'av.id as value_id', "av.{$name} as value", 'av.swatch']);

        foreach ($rows as $row) {
            $choices[(string) $row->variant_id][] = new VariantChoice((string) $row->attribute_id, (string) $row->attribute, (string) $row->value_id, (string) $row->value, $row->swatch === null ? null : (string) $row->swatch);
        }

        $details = [];
        $rows = $this->db->table('catalog.variant_details as d')
            ->join('catalog.attributes as a', 'a.id', '=', 'd.attribute_id')
            ->whereIn('d.variant_id', $variantIds)
            ->orderBy('a.position')->orderBy('a.id')
            ->get(['d.variant_id', 'd.'.self::column('text', $locale).' as text', 'd.number', "a.{$name} as name", 'a.'.self::column('unit', $locale).' as unit']);

        foreach ($rows as $row) {
            $value = $row->text !== null ? (string) $row->text : self::number((string) $row->number).($row->unit === null ? '' : ' '.$row->unit);
            $details[(string) $row->variant_id][] = new VariantDetail((string) $row->name, $value, $row->text === null && $row->unit !== null);
        }

        return array_values(array_map(static fn (stdClass $row): ShopVariant => new ShopVariant(
            (string) $row->variant_id,
            $choices[(string) $row->variant_id] ?? [],
            (bool) $row->sells_retail,
            (bool) $row->sells_wholesale,
            // Ending soon and orderable now (amendment 16(h)); no facts yet: neither.
            (bool) $row->ending_soon && $row->orderable !== false,
            [],
            $details[(string) $row->variant_id] ?? [],
            $row->weight_grams === null ? null : (int) $row->weight_grams,
            $row->length_mm === null ? null : (int) $row->length_mm,
            $row->width_mm === null ? null : (int) $row->width_mm,
            $row->height_mm === null ? null : (int) $row->height_mm,
            // Its retail price as Pricing pushed it (amendment 35); none yet: not priced. A size sold wholesale
            // only has none here: its wholesale price is Pricing's section's (`pricing.wholesale`).
            $row->price_minor === null || ! $row->sells_retail ? null : (int) $row->price_minor,
            $row->price_before_minor === null || ! $row->sells_retail ? null : (int) $row->price_before_minor,
            // Sold out, as Inventory told it, or no price here (amendment 39); never told: §1.3's rule, it can be ordered.
            $row->orderable !== false && $row->price_minor !== null,
        ), $variants));
    }

    public function choices(string $storeId, string $locale, ShopperKind $viewer, string $productId, array $onSaleVariantIds): array
    {
        $name = self::column('name', $locale);
        $onSale = self::ulids($onSaleVariantIds);
        $rows = $this->db->table('catalog.variants as v')
            ->join('catalog.variant_values as vv', 'vv.variant_id', '=', 'v.id')
            ->join('catalog.attributes as a', 'a.id', '=', 'vv.attribute_id')
            ->join('catalog.attribute_values as av', 'av.id', '=', 'vv.value_id')
            ->leftJoin('catalog.product_attributes as pa', static function ($join): void {
                $join->on('pa.product_id', '=', 'v.product_id')->on('pa.attribute_id', '=', 'vv.attribute_id');
            })
            ->leftJoin('catalog.store_variants as sv', static function ($join) use ($storeId): void {
                $join->where('sv.store_id', $storeId)->on('sv.variant_id', '=', 'v.id');
            })
            ->select(['a.id as attribute_id', "a.{$name} as attribute", 'a.is_colour', 'av.id as value_id', "av.{$name} as value", 'av.swatch'])
            ->selectRaw('bool_or('.self::among('v.id', $onSale).') AS on_sale', $onSale)
            ->where('v.product_id', $productId)
            ->where('v.is_archived', false)
            // An individual is never offered a size sold wholesale only here (amendment 14(e)).
            ->when($viewer === ShopperKind::Individual, static fn (Builder $retail): Builder => $retail->where(
                static fn (Builder $side): Builder => $side->whereNull('sv.sells_retail')->orWhere('sv.sells_retail', true),
            ))
            ->groupBy('a.id', 'av.id', 'pa.position')
            ->orderByRaw('pa.position NULLS LAST')->orderBy('a.position')->orderBy('a.id')->orderBy('av.position')->orderBy('av.id')
            ->get();

        $choices = [];

        foreach ($rows as $row) {
            $choices[(string) $row->attribute_id] ??= ['name' => (string) $row->attribute, 'colour' => (bool) $row->is_colour, 'values' => []];
            $choices[(string) $row->attribute_id]['values'][] = new ShopChoiceValue((string) $row->value_id, (string) $row->value, $row->swatch === null ? null : (string) $row->swatch, (bool) $row->on_sale);
        }

        return array_map(
            static fn (string $id, array $choice): ShopChoice => new ShopChoice($id, $choice['name'], $choice['colour'], $choice['values']),
            array_keys($choices),
            $choices,
        );
    }

    public function picked(string $productId, string $kind): array
    {
        return array_values(array_map('strval', $this->db->table('catalog.product_relations')
            ->where('product_id', $productId)
            ->where('kind', $kind)
            ->orderBy('position')
            ->pluck('related_id')
            ->all()));
    }

    public function wordPairs(array $words): array
    {
        if ($words === []) {
            return [];
        }

        // The words hold letters and digits only (SearchTerms), so none is a LIKE wildcard. The
        // list is short and shared; the words are matched exactly by SearchTerms afterwards.
        return array_values(array_map(
            static fn (stdClass $row): array => [(string) $row->word_a, (string) $row->word_b],
            $this->db->table('catalog.word_pairs')
                ->where(static function (Builder $any) use ($words): void {
                    foreach ($words as $word) {
                        $any->orWhere('word_a', 'like', '%'.$word.'%')->orWhere('word_b', 'like', '%'.$word.'%');
                    }
                })
                ->orderBy('word_a')->orderBy('word_b')
                ->get(['word_a', 'word_b'])
                ->all(),
        ));
    }

    public function search(string $storeId, string $locale, ShopperKind $viewer, SearchTerms $terms, ?SearchCursor $after, int $limit): SearchResults
    {
        // The nearness text is the page's name, then the other one, a line apart (DatabaseListingRows).
        // Ranked by four keys, the last a page ended on where the next starts (P16): the tier, the
        // nearness inside the nearest tier only, the sales rank — none after every rank — and the id.
        $found = $this->db->table(self::LISTING.' as l')
            ->select([
                'l.product_id', 'l.name', 'l.slug', 'l.card_photo', 'l.sales_rank', 'l.card_variant_id', 'l.retail_card_variant_id',
                'l.ending_soon_companies', 'l.ending_soon_individuals', 'l.retail_price_minor', 'l.retail_price_before_minor', 'l.retail_from_minor',
                'l.wholesale_from_minor', 'l.wholesale_from_before_minor', 'l.for_companies',
                // The card's facts, as every list's card has them (shop-design.md §4).
                'l.brand_name', 'l.unit', 'l.sizes_individuals', 'l.sizes_companies', 'l.one_size_individuals', 'l.one_size_companies', 'l.sells_wholesale',
                'l.more_photos', 'l.listed_at',
            ])
            ->selectRaw(self::labelsOf($locale, 'l').' AS labels, '.self::ratingOf('l'))
            ->selectRaw(
                'CASE WHEN split_part(l.search_text, chr(10), 1) = ?::text OR split_part(l.search_text, chr(10), 2) = ?::text THEN 1'
                ." WHEN l.search_document @@ to_tsquery('simple', ?) THEN 2"
                .' WHEN ?::text <% l.search_text THEN 3'
                ." WHEN l.search_document @@ to_tsquery('simple', ?) THEN 4"
                .' ELSE 5 END AS tier',
                [$terms->text, $terms->text, $terms->inNames(), $terms->text, $terms->inWords()],
            )
            ->selectRaw('round(word_similarity(?::text, l.search_text)::numeric * 100000)::int AS near', [$terms->text])
            ->selectRaw('count(*) OVER () AS total')
            ->where('l.store_id', $storeId)->where('l.locale', $locale)->where('l.orderable', true)->where('l.brand_visible_by_default', true)
            ->whereRaw(self::seenBy($viewer, 'l.'))
            ->whereRaw("(l.search_document @@ to_tsquery('simple', ?) OR ?::text <% l.search_text)", [$terms->anywhere(), $terms->text]);
        $ranked = $this->db->table($this->db->table($found, 'found')
            ->select('found.*')
            ->selectRaw('CASE WHEN tier = 3 THEN -near ELSE 0 END AS k2, COALESCE(sales_rank::bigint, '.SearchCursor::UNRANKED.') AS k3'), 'ranked');

        if ($after !== null) {
            $key = [$after->tier, $after->nearness, $after->rank];
            $ranked->whereRaw('(tier, k2, k3) > (?, ?, ?) OR ((tier, k2, k3) = (?, ?, ?) AND product_id < ?)', [...$key, ...$key, $after->productId]);
        }

        $rows = $ranked->orderBy('tier')->orderBy('k2')->orderBy('k3')->orderByDesc('product_id')->limit($limit + 1)->get()->all();

        $more = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[count($rows) - 1];

        return new SearchResults(
            $this->cards($rows, $viewer),
            $rows === [] ? 0 : (int) $rows[0]->total,
            $more && $last instanceof stdClass ? SearchCursor::after((int) $last->tier, (int) $last->k2, (int) $last->k3, (string) $last->product_id)->text() : null,
        );
    }

    /** What a category's page lists: everything below it in the pages, a product left in one that is off not. */
    private function inCategoryPages(string $storeId, string $locale, ShopperKind $viewer, string $categoryId): Builder
    {
        return $this->listed($storeId, $locale, $viewer)
            ->whereRaw('category_path @> ARRAY[?]::text[]', [$categoryId])
            ->where('in_category_pages', true);
    }

    /** What this viewer can order in this store, in this language, each row with its labels. */
    private function listed(string $storeId, string $locale, ShopperKind $viewer): Builder
    {
        return $this->db->table(self::LISTING)
            ->select(self::LISTING.'.*')
            ->selectRaw(self::labelsOf($locale, self::LISTING).' AS labels')
            ->selectRaw(self::ratingOf(self::LISTING))
            ->where('store_id', $storeId)->where('locale', $locale)->where('orderable', true)->whereRaw(self::seenBy($viewer));
    }

    /**
     * A row's rating (amendment 25): the product's pushed sum and count — global — and whether the
     * row's store shows ratings, read in the row's own query, never kept in the listing.
     *
     * @param  'l'|'catalog.listing'  $table
     * @return literal-string
     */
    private static function ratingOf(string $table): string
    {
        return "(SELECT pr.rating_sum FROM catalog.product_ratings pr WHERE pr.product_id = {$table}.product_id) AS rating_sum,"
            ." (SELECT pr.rating_count FROM catalog.product_ratings pr WHERE pr.product_id = {$table}.product_id) AS rating_count,"
            ." COALESCE((SELECT d.shown FROM catalog.store_rating_display d WHERE d.store_id = {$table}.store_id), true) AS ratings_shown";
    }

    /**
     * A row's place in the rating sort (amendment 25; feedback.md §1.2, answer 15): its average pulled
     * toward the store's — `(5 × C + sum) / (5 + count)` — in millionths, so a page's cursor carries it
     * as a whole number; none for a product without reviews, which comes last. `C` is bound.
     *
     * @return literal-string
     */
    private static function ratingKey(): string
    {
        return '(SELECT round(((5 * ?::numeric) + pr.rating_sum) / (5 + pr.rating_count) * 1000000)::bigint'
            .' FROM catalog.product_ratings pr WHERE pr.product_id = '.self::LISTING.'.product_id AND pr.rating_count > 0)';
    }

    /**
     * The store's average, `C` (answer 15): every approved review of the products the store sells —
     * its listing rows, any language, any viewer, **sold out and unpriced ones too**: stock does not count
     * (feedback.md §1.2, §9.1b #19; catalog.md amendment 40(c)), so a flip moves no key — or none when none has a review, so every
     * product comes last alike. From the store's listing rows (their key's first column), each product
     * once.
     */
    private function storeAverage(string $storeId): ?string
    {
        $average = $this->db->table($this->db->table(self::LISTING)->distinct()->where('store_id', $storeId)->select('product_id'), 'sold')
            ->join('catalog.product_ratings as pr', 'pr.product_id', '=', 'sold.product_id')
            ->selectRaw('SUM(pr.rating_sum)::numeric / NULLIF(SUM(pr.rating_count), 0) AS average')
            ->first();

        return $average instanceof stdClass && $average->average !== null ? (string) $average->average : null;
    }

    /**
     * A row's labels, in the list's order as it is now — moving a label in the list rewrites no row
     * (§1.8) — read in the row's own query.
     *
     * @param  'l'|'catalog.listing'  $table
     * @return literal-string
     */
    private static function labelsOf(string $locale, string $table): string
    {
        $name = $locale === 'ar' ? 'name_ar' : 'name_en';

        return "(SELECT json_agg(json_build_object('name', lb.{$name}, 'tone', lb.tone) ORDER BY lb.position, lb.id)"
            ." FROM catalog.labels lb WHERE lb.id = ANY({$table}.label_ids::bpchar[]))";
    }

    /**
     * Whom a row is shown to (catalog.md §1.13, amendment 14): an individual a row individuals see —
     * its category on for them, a variant sold retail — a company a row companies see, and **a guest
     * what either kind of account sees** (P25), so a category switched off for both is seen by no one.
     * A fixed fragment, never a value from the request.
     *
     * @param  ''|'l.'  $table  the listing's alias in the query, if it has one
     * @return literal-string
     */
    private static function seenBy(ShopperKind $viewer, string $table = ''): string
    {
        return match ($viewer) {
            ShopperKind::Individual => "{$table}for_individuals",
            ShopperKind::Company => "{$table}for_companies",
            ShopperKind::Guest => "({$table}for_individuals OR {$table}for_companies)",
        };
    }

    /** Best-selling first — none ranked until Sales pushes ranks (§2.2) — then newest. */
    private static function ordered(Builder $query): Builder
    {
        return $query->orderByRaw('sales_rank ASC NULLS LAST')->orderByDesc('product_id');
    }

    private function page(string $storeId, Builder $query, string $locale, ShopperKind $viewer, ?Cursor $after, int $limit, string $sort): CardPage
    {
        if ($sort === ShopFilters::RATING) {
            return $this->ratedPage($storeId, $query, $viewer, $after, $limit);
        }

        if ($sort === ShopFilters::PRICE_LOW || $sort === ShopFilters::PRICE_HIGH) {
            return $this->pricedPage($query, $viewer, $after, $limit, $sort === ShopFilters::PRICE_HIGH);
        }

        // Newest: by id alone, a ULID being in the order it was made (P15).
        $newest = $sort === ShopFilters::NEWEST;

        if ($after !== null && $newest) {
            $query->where('product_id', '<', $after->productId);
        } elseif ($after !== null) {
            $query->where(static function (Builder $where) use ($after): void {
                if ($after->salesRank === null) {
                    $where->whereNull('sales_rank')->where('product_id', '<', $after->productId);

                    return;
                }

                $where->where('sales_rank', '>', $after->salesRank)
                    ->orWhere(static fn (Builder $tie): Builder => $tie->where('sales_rank', $after->salesRank)->where('product_id', '<', $after->productId))
                    ->orWhereNull('sales_rank');
            });
        }

        $rows = ($newest ? $query->orderByDesc('product_id') : self::ordered($query))->limit($limit + 1)->get()->all();
        $more = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[count($rows) - 1];

        return new CardPage(
            $this->cards($rows, $viewer),
            $more && $last instanceof stdClass ? Cursor::after($newest || $last->sales_rank === null ? null : (int) $last->sales_rank, (string) $last->product_id)->text() : null,
        );
    }

    /**
     * Best-rated first (amendment 25): the weighted key, highest first, products without reviews last,
     * ties and the unrated newest first; keyset on (key, id), the store's average read once a page. A
     * review approved between two pages moves the keys, so a product may show twice or not at all
     * across them — as it does when Sales' ranks change (accepted: lists are browsed, not audited).
     */
    private function ratedPage(string $storeId, Builder $query, ShopperKind $viewer, ?Cursor $after, int $limit): CardPage
    {
        // The key worked out once per row, in a derived table the page then walks.
        $rated = $this->db->table($query->selectRaw(self::ratingKey().' AS rating_key', [$this->storeAverage($storeId)]), 'rated');

        if ($after !== null && $after->salesRank === null) {
            $rated->whereNull('rating_key')->where('product_id', '<', $after->productId);
        } elseif ($after !== null) {
            $rated->where(static fn (Builder $where): Builder => $where->where('rating_key', '<', $after->salesRank)
                ->orWhere(static fn (Builder $tie): Builder => $tie->where('rating_key', $after->salesRank)->where('product_id', '<', $after->productId))
                ->orWhereNull('rating_key'));
        }

        $rows = $rated->orderByRaw('rating_key DESC NULLS LAST')->orderByDesc('product_id')->limit($limit + 1)->get()->all();
        $more = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[count($rows) - 1];

        return new CardPage(
            $this->cards($rows, $viewer),
            $more && $last instanceof stdClass ? Cursor::after($last->rating_key === null ? null : (int) $last->rating_key, (string) $last->product_id)->text() : null,
        );
    }

    /**
     * By price (shop-design.md §5.3): the card's price - the least a retail size costs, "From" where they
     * differ, and for a company or a guest the wholesale "from" where nothing sells retail - lowest or
     * highest first, products with no price last, ties newest first; keyset on (key, id) as the rating
     * sort's. A price changed between two pages moves a product as a rank does (accepted the same way).
     */
    private function pricedPage(Builder $query, ShopperKind $viewer, ?Cursor $after, int $limit, bool $highest): CardPage
    {
        $key = $viewer === ShopperKind::Individual
            ? 'COALESCE(retail_from_minor, retail_price_minor)'
            : 'COALESCE(retail_from_minor, retail_price_minor, wholesale_from_minor)';
        $priced = $this->db->table($query->selectRaw("{$key} AS price_key"), 'priced');
        $beyond = $highest ? '<' : '>';

        if ($after !== null && $after->salesRank === null) {
            $priced->whereNull('price_key')->where('product_id', '<', $after->productId);
        } elseif ($after !== null) {
            $priced->where(static fn (Builder $where): Builder => $where->where('price_key', $beyond, $after->salesRank)
                ->orWhere(static fn (Builder $tie): Builder => $tie->where('price_key', $after->salesRank)->where('product_id', '<', $after->productId))
                ->orWhereNull('price_key'));
        }

        $rows = $priced->orderByRaw('price_key '.($highest ? 'DESC' : 'ASC').' NULLS LAST')->orderByDesc('product_id')->limit($limit + 1)->get()->all();
        $more = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[count($rows) - 1];

        return new CardPage(
            $this->cards($rows, $viewer),
            $more && $last instanceof stdClass ? Cursor::after($last->price_key === null ? null : (int) $last->price_key, (string) $last->product_id)->text() : null,
        );
    }

    /**
     * Each card with the variant it shows to this viewer (amendment 14(f)): the first an individual can
     * buy — a retail one — or, for a company or a guest, the first on sale here (§2.2: companies and
     * guests share a card); its labels, read with it; its side's "Last pieces" (amendment 16(h)); and its
     * price (amendment 35): retail for every viewer — the retail card size's, and "From" — and "Wholesale
     * from" for a company or a guest, with its price before while an offer lowers it (amendment 45).
     *
     * @param  array<array-key, mixed>  $rows  listing rows, each with its labels
     * @return list<ProductCard>
     */
    private function cards(array $rows, ShopperKind $viewer): array
    {
        $individual = $viewer === ShopperKind::Individual;
        $rows = array_values(array_filter($rows, static fn (mixed $row): bool => $row instanceof stdClass));

        return array_map(static function (stdClass $row) use ($individual): ProductCard {
            /** @var array<string, array<string, string>>|null $photo */
            $photo = self::json($row->card_photo);
            /** @var list<array{name: string, tone: string}> $labels */
            $labels = self::json($row->labels) ?? [];

            return new ProductCard(
                (string) $row->product_id,
                (string) $row->name,
                (string) $row->slug,
                $photo,
                array_map(static fn (array $label): CardLabel => new CardLabel((string) $label['name'], (string) $label['tone']), $labels),
                (string) ($individual ? $row->retail_card_variant_id : $row->card_variant_id),
                (bool) ($individual ? $row->ending_soon_individuals : $row->ending_soon_companies),
                // Stars only where the store shows ratings, and once there is a review (amendment 25).
                (bool) ($row->ratings_shown ?? true) && (int) ($row->rating_count ?? 0) > 0 ? CardRating::of((int) $row->rating_sum, (int) $row->rating_count) : null,
                CardPrice::of(
                    self::minor($row->retail_price_minor),
                    self::minor($row->retail_price_before_minor),
                    self::minor($row->retail_from_minor),
                    // Never an individual's; a guest's only where companies may buy it (its category open to them).
                    $individual || ! (bool) ($row->for_companies ?? true) ? null : self::minor($row->wholesale_from_minor),
                    // Its normal price, crossed out beside it while an offer takes it lower (amendment 45).
                    self::minor($row->wholesale_from_before_minor),
                ),
                // The card to the design (shop-design.md §4.1, §10.6), each side's.
                ($row->brand_name ?? null) === null ? null : (string) $row->brand_name,
                (string) ($row->unit ?? 'PIECE'),
                // Each read with a fallback: a row written before these facts existed, or a read that names its columns, has none.
                (int) (($individual ? ($row->sizes_individuals ?? null) : ($row->sizes_companies ?? null)) ?? 0),
                self::oneSize(self::json($individual ? ($row->one_size_individuals ?? null) : ($row->one_size_companies ?? null))),
                (bool) ($row->sells_wholesale ?? false),
                array_values(self::json($row->more_photos ?? null) ?? []),
                ($row->sales_rank ?? null) === null ? null : (int) $row->sales_rank,
                ($row->listed_at ?? null) === null ? null : (string) $row->listed_at,
            );
        }, $rows);
    }

    /**
     * What a card's Add to cart adds of a product's one size, as the row keeps it: none unless it is whole.
     *
     * @param  array<array-key, mixed>|null  $kept
     * @return array{variant: string, mode: string, minimum: int}|null
     */
    private static function oneSize(?array $kept): ?array
    {
        $variant = $kept['variant'] ?? null;
        $mode = $kept['mode'] ?? null;
        $minimum = $kept['minimum'] ?? null;

        return is_string($variant) && in_array($mode, ['RETAIL', 'WHOLESALE'], true) && is_int($minimum) ? ['variant' => $variant, 'mode' => $mode, 'minimum' => $minimum] : null;
    }

    private static function minor(mixed $amount): ?int
    {
        return $amount === null ? null : (int) $amount;
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private static function json(mixed $text): ?array
    {
        if ($text === null) {
            return null;
        }

        $decoded = json_decode((string) $text, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * The ids that are ULIDs, in small letters; any other finds nothing without asking.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function ulids(array $ids): array
    {
        return array_values(array_unique(array_map('strtolower', array_filter($ids, Ulids::valid(...)))));
    }

    /**
     * A short list's test inside a fragment, each id its own binding; an empty list matches nothing.
     *
     * @param  literal-string  $column
     * @param  list<string>  $ids
     * @return literal-string
     */
    private static function among(string $column, array $ids): string
    {
        return $ids === [] ? 'false' : $column.' IN ('.implode(', ', array_fill(0, count($ids), '?')).')';
    }

    /** A detail's number as written: no trailing zeros after the point (numeric(12,3)). */
    private static function number(string $number): string
    {
        return str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number;
    }

    private static function other(string $locale): string
    {
        return $locale === 'ar' ? 'en' : 'ar';
    }

    private static function column(string $name, string $locale): string
    {
        return $name.($locale === 'ar' ? '_ar' : '_en');
    }
}
