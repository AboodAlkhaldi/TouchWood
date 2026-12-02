<?php

declare(strict_types=1);

namespace Modules\Sync\Infrastructure\Eloquent;

use Illuminate\Database\Connection;
use Modules\Sync\Application\Report\SyncLog;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/**
 * The report's and the reads' rows, straight from `sync.*` - one query a page, one a count. Keyset pages
 * compare the row's key as a whole (`(seen_at, id) < (?, ?)`), so a row is never shown twice or skipped
 * however many come in between.
 */
final readonly class DatabaseSyncLog implements SyncLog
{
    public function __construct(
        private Connection $db,
    ) {}

    public function openEntries(StoreId $store, ?string $kind, ?array $after, int $limit): array
    {
        $query = $this->db->table('sync.report_entries')->where('store_id', $store->value)->whereNull('closed_at')
            ->when($kind !== null, static fn ($query) => $query->where('kind', $kind));

        if ($after !== null) {
            $query->whereRowValues(['seen_at', 'id'], '<', $after);
        }

        $rows = $query->orderByDesc('seen_at')->orderByDesc('id')->limit($limit)->get()->all();

        return array_values(array_map(self::entry(...), $rows));
    }

    public function openByKind(StoreId $store): array
    {
        $counts = [];

        foreach ($this->db->table('sync.report_entries')->where('store_id', $store->value)->whereNull('closed_at')->groupBy('kind')->selectRaw('kind, count(*) AS open')->get() as $row) {
            $counts[(string) $row->kind] = (int) $row->open;
        }

        return $counts;
    }

    public function openCount(StoreId $store): int
    {
        return $this->db->table('sync.report_entries')->where('store_id', $store->value)->whereNull('closed_at')->count();
    }

    public function openCountIn(?array $stores): int
    {
        if ($stores === []) {
            return 0;
        }

        return $this->db->table('sync.report_entries')->whereNull('closed_at')
            ->when($stores !== null, static fn ($query) => $query->whereIn('store_id', array_map(static fn (StoreId $store): string => $store->value, $stores ?? [])))
            ->count();
    }

    public function reads(StoreId $store, ?array $after, int $limit): array
    {
        $query = $this->db->table('sync.reads')->where('store_id', $store->value);

        if ($after !== null) {
            $query->whereRowValues(['queued_at', 'id'], '<', $after);
        }

        $rows = $query->orderByDesc('queued_at')->orderByDesc('id')->limit($limit)->get()->all();

        return array_values(array_map(self::readRow(...), $rows));
    }

    public function readsCount(StoreId $store): int
    {
        return $this->db->table('sync.reads')->where('store_id', $store->value)->count();
    }

    public function read(string $readId): ?array
    {
        $id = strtolower(trim($readId));

        // A read's id is a ULID: anything else is no read, never a query the database refuses.
        if (preg_match('/\A[0-9a-hjkmnp-tv-z]{26}\z/', $id) !== 1) {
            return null;
        }

        $row = $this->db->table('sync.reads')->where('id', $id)->first();

        return $row instanceof stdClass ? self::readRow($row) : null;
    }

    public function countsWritten(array $readIds): array
    {
        if ($readIds === []) {
            return [];
        }

        $rows = $this->db->table('sync.reads as r')
            ->select('r.id')
            ->selectSub($this->db->table('sync.read_lines as l')->selectRaw('count(*)')->whereColumn('l.read_id', 'r.id')->where('l.kind', 'PRICE'), 'prices')
            ->selectSub($this->db->table('sync.read_lines as l')->selectRaw('count(*)')->whereColumn('l.read_id', 'r.id')->where('l.kind', 'STOCK'), 'stock')
            // As a finished read counts them (DatabaseReadReports::skipped): each unknown code, each size skipped.
            ->selectSub($this->db->table('sync.read_reports as p')
                ->selectRaw("count(*) FILTER (WHERE p.kind = 'UNKNOWN_CODE') + count(DISTINCT p.variant_id) FILTER (WHERE p.kind IN ('ARCHIVED_SKIPPED', 'BAD_VALUE'))")
                ->whereColumn('p.read_id', 'r.id'), 'skipped')
            ->whereIn('r.id', $readIds)
            ->get();
        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row->id] = ['prices' => (int) $row->prices, 'stock' => (int) $row->stock, 'skipped' => (int) $row->skipped];
        }

        return $counts;
    }

    public function sections(string $readId): array
    {
        $row = $this->db->table('sync.read_reports')
            ->where('read_id', $readId)
            ->selectRaw('count(*) AS reported')
            ->selectSub($this->db->table('sync.read_lines')->selectRaw('count(*)')->where('read_id', $readId)->where('kind', 'PRICE'), 'prices')
            ->selectSub($this->db->table('sync.read_lines')->selectRaw('count(*)')->where('read_id', $readId)->where('kind', 'STOCK'), 'stock')
            ->first();

        return ['prices' => (int) ($row->prices ?? 0), 'stock' => (int) ($row->stock ?? 0), 'reported' => (int) ($row->reported ?? 0)];
    }

    public function lines(string $readId, string $kind, int $page, int $perPage): array
    {
        return array_values(array_map(static fn (stdClass $row): array => [
            'variantId' => (string) $row->variant_id,
            'code' => $row->code === null ? null : (string) $row->code,
            'before' => $row->before === null ? null : (string) $row->before,
            'after' => (string) $row->after,
        ], $this->db->table('sync.read_lines')->where('read_id', $readId)->where('kind', $kind)->orderBy('id')->forPage($page, $perPage)->get()->all()));
    }

    public function reported(string $readId, int $page, int $perPage): array
    {
        return array_values(array_map(static fn (stdClass $row): array => [
            'kind' => (string) $row->kind,
            'code' => $row->code === null ? null : (string) $row->code,
            'variantId' => $row->variant_id === null ? null : (string) $row->variant_id,
            'saleId' => $row->sale_id === null ? null : (string) $row->sale_id,
            'detail' => self::detail($row->detail),
        ], $this->db->table('sync.read_reports')->where('read_id', $readId)->orderBy('kind')->orderBy('id')->forPage($page, $perPage)->get()->all()));
    }

    public function status(StoreId $store): array
    {
        // From the store itself, so the row is there with no connection yet.
        $row = $this->db->query()
            ->fromSub($this->db->query()->selectRaw('?::text AS id', [$store->value]), 's')
            ->leftJoin('sync.connections as c', 'c.store_id', '=', 's.id')
            ->select('c.provider', 'c.state', 'c.last_error', 'c.last_full_read_at')
            ->selectSub($this->db->table('sync.reads')->select('finished_at')->whereColumn('store_id', 's.id')->where('state', 'DONE')->orderByDesc('finished_at')->limit(1), 'last_read_at')
            ->selectSub($this->db->table('sync.reads')->selectRaw("kind || ' ' || started_at")->whereColumn('store_id', 's.id')->where('state', 'RUNNING')->limit(1), 'running')
            ->selectSub($this->db->table('sync.reads')->selectRaw("kind || ' ' || queued_at")->whereColumn('store_id', 's.id')->where('state', 'QUEUED')->orderBy('queued_at')->orderBy('id')->limit(1), 'waiting')
            ->first();
        $moment = static function (mixed $value): ?array {
            if ($value === null) {
                return null;
            }

            [$kind, $at] = explode(' ', (string) $value, 2);

            return ['kind' => $kind, 'at' => $at];
        };

        return [
            'provider' => $row?->provider === null ? null : (string) $row->provider,
            'state' => $row?->state === null ? null : (string) $row->state,
            'lastError' => $row?->last_error === null ? null : (string) $row->last_error,
            'lastFullReadAt' => $row?->last_full_read_at === null ? null : (string) $row->last_full_read_at,
            'lastReadAt' => $row?->last_read_at === null ? null : (string) $row->last_read_at,
            'running' => $moment($row?->running),
            'waiting' => $moment($row?->waiting),
        ];
    }

    public function glance(): array
    {
        $glance = ['wired' => [], 'nowWaiting' => []];

        foreach ($this->db->table('sync.connections')
            ->selectRaw("'wired' AS what, store_id")
            ->union($this->db->table('sync.reads')->selectRaw("'nowWaiting' AS what, store_id")->where('state', 'QUEUED')->where('kind', 'NOW'))
            ->get() as $row) {
            $glance[$row->what === 'wired' ? 'wired' : 'nowWaiting'][] = (string) $row->store_id;
        }

        return $glance;
    }

    /**
     * @return array<string, mixed>
     */
    private static function detail(mixed $detail): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) $detail, true, flags: JSON_THROW_ON_ERROR);

        return $decoded;
    }

    /**
     * @return array{id: int, kind: string, code: string|null, variantId: string|null, saleId: string|null, detail: array<string, mixed>, openedAt: string, seenAt: string}
     */
    private static function entry(stdClass $row): array
    {
        return [
            'id' => (int) $row->id,
            'kind' => (string) $row->kind,
            'code' => $row->code === null ? null : (string) $row->code,
            'variantId' => $row->variant_id === null ? null : (string) $row->variant_id,
            'saleId' => $row->sale_id === null ? null : (string) $row->sale_id,
            'detail' => self::detail($row->detail),
            'openedAt' => (string) $row->opened_at,
            'seenAt' => (string) $row->seen_at,
        ];
    }

    /**
     * @return array{id: string, storeId: string, kind: string, state: string, codes: list<string>|null, requestedById: string|null, pricesChanged: int, stockChanged: int, skipped: int, error: string|null, queuedAt: string, startedAt: string|null, finishedAt: string|null}
     */
    private static function readRow(stdClass $row): array
    {
        /** @var list<string>|null $codes */
        $codes = $row->codes === null ? null : json_decode((string) $row->codes, true, flags: JSON_THROW_ON_ERROR);

        return [
            'id' => (string) $row->id,
            'storeId' => (string) $row->store_id,
            'kind' => (string) $row->kind,
            'state' => (string) $row->state,
            'codes' => $codes,
            'requestedById' => $row->requested_by_id === null ? null : (string) $row->requested_by_id,
            'pricesChanged' => (int) $row->prices_changed,
            'stockChanged' => (int) $row->stock_changed,
            'skipped' => (int) $row->skipped,
            'error' => $row->error === null ? null : (string) $row->error,
            'queuedAt' => (string) $row->queued_at,
            'startedAt' => $row->started_at === null ? null : (string) $row->started_at,
            'finishedAt' => $row->finished_at === null ? null : (string) $row->finished_at,
        ];
    }
}
