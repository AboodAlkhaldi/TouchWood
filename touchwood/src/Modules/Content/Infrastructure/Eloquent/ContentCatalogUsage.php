<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Catalog\Public\Contracts\CatalogUsage;
use Modules\Catalog\Public\Dto\CatalogUseDto;
use Modules\Catalog\Public\Enums\CatalogItem;
use stdClass;

/**
 * What Content holds on to of Catalog's (content.md §1.1 rule 17; catalog.md amendment 19): **the categories its
 * banners and smart bars name, and the categories and brands a campaign run names while it may still price them**
 * (`content.campaign_run_targets`, kept for a draft, scheduled or live run), and the categories a partner worked on
 * (`content.partner_categories`, changes-2026-12.md §2.2, any state), so Catalog refuses to delete one in use,
 * naming the use, rather than a listing banner silently widening to every list or a campaign losing its target. Each
 * has its RESTRICT key behind this. One query whatever the number of ids. Linked products are only ready ones, which
 * Catalog never deletes.
 */
final readonly class ContentCatalogUsage implements CatalogUsage
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function usesOf(CatalogItem $item, array $ids): array
    {
        if ($ids === [] || ($item !== CatalogItem::Category && $item !== CatalogItem::Brand)) {
            return [];
        }

        $targets = fn (string $table, string $kind, string $id, string $target): Builder => $this->db->table($table)
            ->selectRaw('?::text AS kind', [$kind])
            ->addSelect(["{$id} as id", "{$target} as target"])
            ->whereIn($target, $ids);

        /** @var list<stdClass> $rows */
        $rows = ($item === CatalogItem::Category
            ? $targets('content.banners', 'banner', 'id', 'category_id')
                ->unionAll($targets('content.smart_bars', 'smart_bar', 'id', 'category_id'))
                ->unionAll($targets('content.campaign_run_targets', 'campaign', 'run_id', 'category_id'))
                ->unionAll($targets('content.partner_categories', 'partner', 'partner_id', 'category_id'))
                ->orderBy('kind')->orderBy('id')
            : $targets('content.campaign_run_targets', 'campaign', 'run_id', 'brand_id')->orderBy('id'))
            ->get()->all();

        return array_map(static fn (stdClass $row): CatalogUseDto => new CatalogUseDto('content', (string) $row->kind, (string) $row->id, $item, (string) $row->target), $rows);
    }
}
