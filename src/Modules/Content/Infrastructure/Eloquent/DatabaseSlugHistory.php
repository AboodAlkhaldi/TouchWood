<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Modules\Content\Domain\Repository\SlugHistory;
use stdClass;

/** `SlugHistory` in SQL (content.md §5: `content.slug_history`). */
final readonly class DatabaseSlugHistory implements SlugHistory
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function holder(string $storeId, string $kind, string $locale, string $slug): ?string
    {
        $row = $this->db->table('content.slug_history')
            ->where(['store_id' => strtolower($storeId), 'kind' => $kind, 'locale' => $locale, 'slug' => $slug])
            ->first(['item_id']);

        return $row instanceof stdClass ? (string) $row->item_id : null;
    }

    public function record(string $storeId, string $kind, string $itemId, string $locale, string $slug): void
    {
        $this->db->table('content.slug_history')->insertOrIgnore([
            'id' => strtolower((string) Str::ulid()),
            'store_id' => strtolower($storeId),
            'kind' => $kind,
            'item_id' => strtolower($itemId),
            'locale' => $locale,
            'slug' => $slug,
            'created_at' => Rows::at(CarbonImmutable::now()->toDateTimeImmutable()),
        ]);
    }

    public function claim(string $storeId, string $kind, string $itemId, string $locale, string $slug): void
    {
        $row = ['store_id' => strtolower($storeId), 'kind' => $kind, 'locale' => $locale, 'slug' => $slug, 'item_id' => strtolower($itemId)];

        // Its own already: kept as it is. Anyone else's: the insert meets slug_history_unique.
        if ($this->db->table('content.slug_history')->where($row)->exists()) {
            return;
        }

        $this->db->table('content.slug_history')->insert([...$row, 'id' => strtolower((string) Str::ulid()), 'created_at' => Rows::at(CarbonImmutable::now()->toDateTimeImmutable())]);
    }

    public function handOver(string $kind, string $fromItemId, string $toItemId, array $storeIds): void
    {
        if ($storeIds === []) {
            return;
        }

        $this->db->table('content.slug_history')->where('kind', $kind)->where('item_id', strtolower($fromItemId))->whereIn('store_id', array_map(strtolower(...), $storeIds))->update(['item_id' => strtolower($toItemId)]);
    }

    public function takeOver(string $storeId, string $kind, string $locale, string $slug, string $toItemId): void
    {
        $this->db->table('content.slug_history')->where(['store_id' => strtolower($storeId), 'kind' => $kind, 'locale' => $locale, 'slug' => $slug])->update(['item_id' => strtolower($toItemId)]);
    }

    public function forgetIn(string $kind, string $itemId, array $storeIds): void
    {
        if ($storeIds === []) {
            return;
        }

        $this->db->table('content.slug_history')->where('kind', $kind)->where('item_id', strtolower($itemId))->whereIn('store_id', array_map(strtolower(...), $storeIds))->delete();
    }

    public function forget(string $kind, string $itemId): void
    {
        $this->db->table('content.slug_history')->where('kind', $kind)->where('item_id', strtolower($itemId))->delete();
    }

    public function slugsOf(string $kind, string $itemId): array
    {
        return array_values(array_map(
            static fn (stdClass $row): string => (string) $row->slug,
            $this->db->table('content.slug_history')->where('kind', $kind)->where('item_id', strtolower($itemId))
                ->orderBy('created_at')->orderBy('id')
                ->get(['slug'])->all(),
        ));
    }
}
