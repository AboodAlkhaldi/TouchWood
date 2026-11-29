<?php

declare(strict_types=1);

namespace Modules\Sync\Infrastructure\Eloquent;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use JsonException;
use Modules\Sync\Application\Report\SyncDays;
use stdClass;

/**
 * Sync's log counted over day windows (sync.md amendment 1). The windows travel as one jsonb list, so a
 * query keeps its one binding however many stores and days it covers; each row of the log is matched to
 * its store's window by the moment it finished (a read) or opened (an entry).
 */
final readonly class DatabaseSyncDays implements SyncDays
{
    private const string WINDOWS = 'jsonb_to_recordset(?::jsonb) AS w(store_id text, day text, from_at timestamptz, to_at timestamptz)';

    public function __construct(
        private Connection $db,
    ) {}

    public function reads(array $windows, array $stoppedCodes): array
    {
        if ($windows === []) {
            return [];
        }

        $stopped = $stoppedCodes === [] ? 'false' : 'r.error IN ('.implode(', ', array_fill(0, count($stoppedCodes), '?')).')';

        /** @var list<stdClass> $rows */
        $rows = $this->db->table('sync.reads as r')
            ->joinSub($this->windows($windows), 'w', static fn (JoinClause $window) => $window->on('r.store_id', '=', 'w.store_id')
                ->on('r.finished_at', '>=', 'w.from_at')->on('r.finished_at', '<', 'w.to_at'))
            ->joinLateral($this->db->query()->selectRaw("CASE WHEN r.state = 'DONE' THEN 'DONE' WHEN {$stopped} THEN 'STOPPED' ELSE 'FAILED' END AS outcome", $stoppedCodes), 'o')
            ->whereIn('r.state', ['DONE', 'FAILED'])
            ->select('w.store_id', 'w.day', 'r.kind', 'o.outcome')
            ->selectRaw('count(*) AS reads')
            ->selectRaw("coalesce(sum(CASE WHEN r.state = 'DONE' THEN r.prices_changed ELSE (SELECT count(*) FROM sync.read_lines l WHERE l.read_id = r.id AND l.kind = 'PRICE') END), 0) AS prices")
            ->selectRaw("coalesce(sum(CASE WHEN r.state = 'DONE' THEN r.stock_changed ELSE (SELECT count(*) FROM sync.read_lines l WHERE l.read_id = r.id AND l.kind = 'STOCK') END), 0) AS stock")
            // As a finished read counts them (DatabaseReadReports::skipped): each unknown code, each size skipped.
            ->selectRaw("coalesce(sum(CASE WHEN r.state = 'DONE' THEN r.skipped ELSE (SELECT count(*) FILTER (WHERE p.kind = 'UNKNOWN_CODE')"
                ." + count(DISTINCT p.variant_id) FILTER (WHERE p.kind IN ('ARCHIVED_SKIPPED', 'BAD_VALUE')) FROM sync.read_reports p WHERE p.read_id = r.id) END), 0) AS skipped")
            ->groupBy('w.store_id', 'w.day', 'r.kind', 'o.outcome')
            ->get()
            ->all();

        return array_map(static fn (stdClass $row): array => [
            'storeId' => (string) $row->store_id,
            'day' => (string) $row->day,
            'kind' => (string) $row->kind,
            'outcome' => (string) $row->outcome,
            'reads' => (int) $row->reads,
            'prices' => (int) $row->prices,
            'stock' => (int) $row->stock,
            'skipped' => (int) $row->skipped,
        ], $rows);
    }

    public function problemsOpened(array $windows): array
    {
        if ($windows === []) {
            return [];
        }

        /** @var list<stdClass> $rows */
        $rows = $this->db->table('sync.report_entries as e')
            ->joinSub($this->windows($windows), 'w', static fn (JoinClause $window) => $window->on('e.store_id', '=', 'w.store_id')
                ->on('e.opened_at', '>=', 'w.from_at')->on('e.opened_at', '<', 'w.to_at'))
            ->select('w.store_id', 'w.day', 'e.kind')
            ->selectRaw('count(*) AS opened')
            ->groupBy('w.store_id', 'w.day', 'e.kind')
            ->get()
            ->all();

        return array_map(static fn (stdClass $row): array => [
            'storeId' => (string) $row->store_id,
            'day' => (string) $row->day,
            'kind' => (string) $row->kind,
            'opened' => (int) $row->opened,
        ], $rows);
    }

    /**
     * @param  list<array{storeId: string, day: string, from: string, to: string}>  $windows
     *
     * @throws JsonException
     */
    private function windows(array $windows): Builder
    {
        return $this->db->query()->fromRaw(self::WINDOWS, [self::json($windows)]);
    }

    /**
     * @param  list<array{storeId: string, day: string, from: string, to: string}>  $windows
     *
     * @throws JsonException
     */
    private static function json(array $windows): string
    {
        return json_encode(array_map(static fn (array $w): array => [
            'store_id' => $w['storeId'],
            'day' => $w['day'],
            'from_at' => $w['from'],
            'to_at' => $w['to'],
        ], $windows), JSON_THROW_ON_ERROR);
    }
}
