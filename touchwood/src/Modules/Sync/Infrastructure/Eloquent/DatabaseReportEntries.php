<?php

declare(strict_types=1);

namespace Modules\Sync\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\Sync\Domain\Repository\ReportEntries;
use Modules\Sync\Domain\ValueObject\ReportKind;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/**
 * `sync.report_entries`: one open per store, kind, code and size - its unique partial index,
 * `report_entries_open`, which an entry seen again lands on. Times are the app's clock.
 */
final readonly class DatabaseReportEntries implements ReportEntries
{
    private const string TABLE = 'sync.report_entries';

    /** The provider's code is kept up to the column's length (sync.md §5). */
    private const int MOST_CODE = 255;

    /** Rows a statement: 7 values each, well under PostgreSQL's bind limit. */
    private const int CHUNK = 500;

    private const int PRUNE_BATCH = 5000;

    private const int IDS_A_STATEMENT = 1000;

    public function __construct(
        private Connection $db,
    ) {}

    public function open(StoreId $store, ReportKind $kind, array $entries): void
    {
        // The same thing twice in one batch is one entry: the statement may not touch a row twice.
        $unique = [];

        foreach ($entries as $entry) {
            $code = $entry['code'] === null ? null : mb_substr($entry['code'], 0, self::MOST_CODE);
            $unique[($code ?? '').'|'.($entry['variantId'] ?? '')] = [...$entry, 'code' => $code];
        }

        $now = CarbonImmutable::now();

        foreach (array_chunk(array_values($unique), self::CHUNK) as $chunk) {
            $values = $bindings = [];

            foreach ($chunk as $entry) {
                $values[] = '(?, ?, ?, ?, ?, ?::jsonb, ?, ?)';
                array_push($bindings, $store->value, $kind->value, $entry['code'], $entry['variantId'], $entry['saleId'], json_encode((object) $entry['detail'], JSON_THROW_ON_ERROR), $now, $now);
            }

            $this->db->statement(
                'INSERT INTO sync.report_entries (store_id, kind, code, variant_id, sale_id, detail, opened_at, seen_at) VALUES '.implode(', ', $values)
                ." ON CONFLICT (store_id, kind, COALESCE(code, ''), COALESCE(variant_id, '')) WHERE closed_at IS NULL"
                .' DO UPDATE SET seen_at = EXCLUDED.seen_at, detail = EXCLUDED.detail, sale_id = EXCLUDED.sale_id,'
                // Another sale stopped, or another discount skipped, on the size: told again (§9.3 #18) - and a
                // campaign run not yet among those skipping it (§9.5 amendment 2); one rejoining tells nothing.
                ." announced_at = CASE WHEN sync.report_entries.sale_id IS DISTINCT FROM EXCLUDED.sale_id OR sync.report_entries.detail->'discount' IS DISTINCT FROM EXCLUDED.detail->'discount'"
                ." OR NOT (COALESCE(EXCLUDED.detail->'runs', '[]'::jsonb) <@ COALESCE(sync.report_entries.detail->'runs', '[]'::jsonb)) THEN NULL ELSE sync.report_entries.announced_at END",
                $bindings,
            );
        }
    }

    public function close(StoreId $store, ReportKind $kind, array $codes, array $variantIds, string $closedBy): int
    {
        $closed = 0;

        // Written as the open-entries index is (`report_entries_open`), so it is used past store and kind.
        foreach ([["COALESCE(code, '')", "COALESCE(variant_id, '')", $codes], ["COALESCE(variant_id, '')", "COALESCE(code, '')", $variantIds]] as [$column, $other, $values]) {
            foreach (array_chunk(array_values(array_unique($values)), 1000) as $chunk) {
                $closed += $this->db->table(self::TABLE)
                    ->where('store_id', $store->value)
                    ->where('kind', $kind->value)
                    ->whereNull('closed_at')
                    ->where($this->db->raw($other), '')
                    ->whereIn($this->db->raw($column), $chunk)
                    ->update(['closed_at' => CarbonImmutable::now(), 'closed_by' => $closedBy]);
            }
        }

        return $closed;
    }

    public function closeKind(StoreId $store, ReportKind $kind, string $closedBy): int
    {
        return $this->db->table(self::TABLE)
            ->where('store_id', $store->value)
            ->where('kind', $kind->value)
            ->whereNull('closed_at')
            ->update(['closed_at' => CarbonImmutable::now(), 'closed_by' => $closedBy]);
    }

    public function findOpen(int $entryId): ?array
    {
        $row = $this->db->table(self::TABLE)->where('id', $entryId)->whereNull('closed_at')->first(['store_id', 'kind', 'code', 'variant_id']);

        return $row === null ? null : [
            'storeId' => (string) $row->store_id,
            'kind' => ReportKind::from((string) $row->kind),
            'code' => $row->code === null ? null : (string) $row->code,
            'variantId' => $row->variant_id === null ? null : (string) $row->variant_id,
        ];
    }

    public function closeOne(int $entryId, string $closedBy): bool
    {
        return $this->db->table(self::TABLE)->where('id', $entryId)->whereNull('closed_at')
            ->update(['closed_at' => CarbonImmutable::now(), 'closed_by' => $closedBy]) === 1;
    }

    public function pruneClosedBefore(DateTimeImmutable $before): int
    {
        $deleted = 0;

        // In batches: a long-closed backlog never holds the table in one statement.
        do {
            $batch = $this->db->table(self::TABLE)
                ->whereIn('id', $this->db->table(self::TABLE)->select('id')->whereNotNull('closed_at')->where('closed_at', '<', $before)->limit(self::PRUNE_BATCH))
                ->delete();
            $deleted += $batch;
        } while ($batch === self::PRUNE_BATCH);

        return $deleted;
    }

    public function keepCampaignRuns(StoreId $store, array $runs, string $closedBy): int
    {
        if ($runs === []) {
            return 0;
        }

        $keep = [];

        foreach ($runs as $variantId => $ofSize) {
            $keep[(string) $variantId] = array_values(array_unique(array_map('strval', $ofSize)));
        }

        // One statement for every size: each open entry's runs narrowed to those still skipping it - only ever a
        // run taken out; one that started skipping since is the next read's to name, and to tell staff of
        // (`open`). Only a row whose runs change is written; one left naming none is closed (the coordinator's
        // pick, 2026-11-10): the next read naming another run opens it again, and tells staff.
        // Every binding sits in the FROM: a SET expression takes none, and updateFrom() binds a join's after
        // the WHERE's - so the closing moment and actor ride in the narrowed rows, and the WHERE binds nothing.
        $narrowed = $this->db->table(self::TABLE.' as o')
            ->joinSub($this->db->query()->fromRaw('jsonb_each(?::jsonb) AS k', [json_encode((object) $keep, JSON_THROW_ON_ERROR)]), 'k', 'k.key', '=', 'o.variant_id')
            ->where('o.store_id', $store->value)
            ->where('o.kind', ReportKind::CampaignSkipped->value)
            ->whereNull('o.closed_at')
            ->where($this->db->raw("COALESCE(o.code, '')"), '')
            ->select('o.id')
            ->selectRaw("COALESCE((SELECT jsonb_agg(run ORDER BY run) FROM jsonb_array_elements_text(COALESCE(o.detail->'runs', '[]'::jsonb)) AS run WHERE run IN (SELECT jsonb_array_elements_text(k.value))), '[]'::jsonb) AS runs")
            ->selectRaw('?::timestamptz AS closing_at, ?::text AS closing_by', [CarbonImmutable::now(), $closedBy]);

        return $this->db->table(self::TABLE.' as e')
            ->joinSub($narrowed, 'n', 'n.id', '=', 'e.id')
            ->whereRaw("COALESCE(e.detail->'runs', '[]'::jsonb) IS DISTINCT FROM n.runs")
            ->updateFrom([
                'detail' => $this->db->raw("jsonb_set(e.detail, '{runs}', n.runs)"),
                'closed_at' => $this->db->raw("CASE WHEN n.runs = '[]'::jsonb THEN n.closing_at ELSE e.closed_at END"),
                'closed_by' => $this->db->raw("CASE WHEN n.runs = '[]'::jsonb THEN n.closing_by ELSE e.closed_by END"),
            ]);
    }

    public function closeSwitchedOn(StoreId $store, array $variantIds): int
    {
        return $this->close($store, ReportKind::OffOrDraftPriced, [], $variantIds, 'CATALOG');
    }

    public function announce(StoreId $store, array $kinds): array
    {
        $kinds = array_map(static fn (ReportKind $kind): string => $kind->value, $kinds);

        // Each entry told once: the rows are locked as they are counted, so a second caller waits, then finds them told.
        $rows = $this->db->transaction(function () use ($store, $kinds): array {
            $rows = $this->db->table(self::TABLE)
                ->where('store_id', $store->value)
                ->whereNull('closed_at')
                ->whereNull('announced_at')
                ->whereIn('kind', $kinds)
                ->lockForUpdate()
                ->get(['id', 'kind'])
                ->all();
            $now = CarbonImmutable::now();

            foreach (array_chunk(array_map(static fn (stdClass $row): int => (int) $row->id, $rows), self::IDS_A_STATEMENT) as $ids) {
                $this->db->table(self::TABLE)->whereIn('id', $ids)->update(['announced_at' => $now]);
            }

            return $rows;
        });
        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row->kind] = ($counts[(string) $row->kind] ?? 0) + 1;
        }

        ksort($counts);

        return $counts;
    }

    public function hasOpen(StoreId $store, ReportKind $kind): bool
    {
        return $this->db->table(self::TABLE)->where('store_id', $store->value)->where('kind', $kind->value)->whereNull('closed_at')->exists();
    }

    public function closeAll(StoreId $store, string $closedBy): int
    {
        return $this->db->table(self::TABLE)
            ->where('store_id', $store->value)
            ->whereNull('closed_at')
            ->update(['closed_at' => CarbonImmutable::now(), 'closed_by' => $closedBy]);
    }
}
