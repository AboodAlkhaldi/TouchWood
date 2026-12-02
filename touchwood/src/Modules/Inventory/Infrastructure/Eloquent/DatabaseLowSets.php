<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Eloquent;

use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use LogicException;
use Modules\Inventory\Domain\Repository\LowSets;
use Modules\Inventory\Domain\ValueObject\LowChanges;
use Modules\Inventory\Domain\ValueObject\LowSet;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/**
 * `inventory.low_sets` and `inventory.low_changes` (inventory.md §5, amendment 1). The lock is a
 * transaction-scoped advisory lock of its own per store - as the stock's (`DatabaseInventoryLocks`), but
 * never the same key, so a recount holding it never stops a change of stock.
 */
final readonly class DatabaseLowSets implements LowSets
{
    private const string MOMENT = 'Y-m-d H:i:s.uP';

    private const string SETS = 'inventory.low_sets';

    private const string CHANGES = 'inventory.low_changes';

    /** Rows a statement, four parameters each: far under PostgreSQL's 65,535. */
    private const int ROWS_A_STATEMENT = 1000;

    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function lock(StoreId $store): ?LowSet
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException("The store's low-set lock is taken inside the recount's transaction.");
        }

        $this->db->select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['inventory:low_set:'.$store->value], false);

        $row = $this->db->table(self::SETS)->useWritePdo()->where('store_id', $store->value)->first(['low', 'out']);

        if (! $row instanceof stdClass) {
            return null;
        }

        return new LowSet(self::ids((string) $row->low), self::ids((string) $row->out));
    }

    public function save(StoreId $store, LowSet $set, DateTimeImmutable $countedAt): void
    {
        $this->db->table(self::SETS)->upsert([[
            'store_id' => $store->value,
            'low' => json_encode($set->low, JSON_THROW_ON_ERROR),
            'out' => json_encode($set->out, JSON_THROW_ON_ERROR),
            'counted_at' => $countedAt->format(self::MOMENT),
        ]], ['store_id'], ['low', 'out', 'counted_at']);
    }

    public function record(StoreId $store, LowChanges $changes, DateTimeImmutable $changedAt): void
    {
        $entries = $changes->entries();

        if ($entries === []) {
            return;
        }

        $at = $changedAt->format(self::MOMENT);

        foreach (array_chunk($entries, self::ROWS_A_STATEMENT) as $chunk) {
            $this->db->table(self::CHANGES)->insert(array_map(static fn (array $entry): array => [
                'store_id' => $store->value,
                'variant_id' => $entry[0],
                'change' => $entry[1],
                'changed_at' => $at,
            ], $chunk));
        }
    }

    public function changes(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to): LowChanges
    {
        $lists = [LowChanges::LOW => [], LowChanges::OUT => [], LowChanges::BACK => []];

        foreach ($this->db->table(self::CHANGES)
            ->useWritePdo()
            ->where('store_id', $store->value)
            ->where('changed_at', '>=', $from->format(self::MOMENT))
            ->where('changed_at', '<', $to->format(self::MOMENT))
            ->groupBy('change', 'variant_id')
            ->orderBy('change')
            ->orderByRaw('variant_id COLLATE "C"')
            ->get(['change', 'variant_id']) as $row) {
            $lists[(string) $row->change][] = (string) $row->variant_id;
        }

        return new LowChanges($lists[LowChanges::LOW], $lists[LowChanges::OUT], $lists[LowChanges::BACK]);
    }

    public function prune(DateTimeImmutable $before): int
    {
        return $this->db->table(self::CHANGES)->where('changed_at', '<', $before->format(self::MOMENT))->delete();
    }

    /**
     * @return list<string>
     */
    private static function ids(string $json): array
    {
        $ids = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return is_array($ids) ? array_values(array_map('strval', $ids)) : [];
    }
}
