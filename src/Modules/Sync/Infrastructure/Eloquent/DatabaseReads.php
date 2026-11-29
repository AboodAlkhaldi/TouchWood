<?php

declare(strict_types=1);

namespace Modules\Sync\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Modules\Sync\Domain\Model\Read;
use Modules\Sync\Domain\Repository\Reads;
use Modules\Sync\Domain\ValueObject\ReadFailure;
use Modules\Sync\Domain\ValueObject\ReadKind;
use Modules\Sync\Infrastructure\Queue\ReadStoreJob;
use Shared\Application\ActorContext;
use Shared\Application\ActorType;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/**
 * `sync.reads`. A read is asked by staff only (its CHECK, `reads_requested_by`); the system's are no
 * one's. One running per store, and one full read of each kind waiting, are the table's unique indexes
 * (`reads_one_running`, `reads_one_waiting`): two workers never both win. Every time written is the
 * app's clock, so the log reads in one order.
 */
final readonly class DatabaseReads implements Reads
{
    private const string TABLE = 'sync.reads';

    /** A waiting notice's or code's read holds this many codes at most (owner, 2026-10-18). */
    public const int MOST_WAITING_CODES = 5000;

    public function __construct(
        private ConnectionInterface $db,
        private ActorContext $actors,
    ) {}

    public function queue(StoreId $store, ReadKind $kind, ?array $codes = null): string
    {
        $actor = $this->actors->current();
        $staff = $actor->type === ActorType::Staff ? $actor : ($actor->requestedBy?->type === ActorType::Staff ? $actor->requestedBy : null);
        $asked = $staff !== null && ! in_array($kind, [ReadKind::Notified, ReadKind::Hourly], true);

        // Twice at most: a waiting read claimed between the refused insert and the look-up leaves room.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $id = strtolower((string) Str::ulid());

            try {
                // A savepoint of its own: a full read already waiting must not abort the caller's work.
                $this->db->transaction(fn () => $this->db->table(self::TABLE)->insert([
                    'id' => $id,
                    'store_id' => $store->value,
                    'kind' => $kind->value,
                    'codes' => $codes === null ? null : json_encode($codes, JSON_THROW_ON_ERROR),
                    'requested_by_type' => $asked ? ActorType::Staff->value : null,
                    'requested_by_id' => $asked ? $staff->id : null,
                    'state' => 'QUEUED',
                    'queued_at' => CarbonImmutable::now(),
                ]));
            } catch (UniqueConstraintViolationException) {
                // One waiting read of each kind (§1.3): a notice's or a code's takes the new codes too -
                // up to 5,000; past them, one full read of the store instead (owner, 2026-10-18).
                $waiting = $codes === null
                    ? $this->db->table(self::TABLE)->where('store_id', $store->value)->where('kind', $kind->value)->where('state', 'QUEUED')->value('id')
                    : $this->mergeCodes($store, $kind, $codes);

                if ($waiting === null && $codes !== null && $this->db->table(self::TABLE)->where('store_id', $store->value)->where('kind', $kind->value)->where('state', 'QUEUED')->exists()) {
                    return $this->queue($store, ReadKind::Now);
                }

                if ($waiting === null) {
                    continue;
                }

                // Its job may be gone (its claim refused while another ran): queued again, harmless.
                $id = (string) $waiting;
            }

            ReadStoreJob::dispatch($id)->afterCommit();

            return $id;
        }

        throw new \RuntimeException('A read could not be queued.');
    }

    public function dropUnfinished(StoreId $store, string $why): int
    {
        return $this->db->table(self::TABLE)
            ->where('store_id', $store->value)
            ->whereIn('state', ['QUEUED', 'RUNNING'])
            ->update(['state' => 'FAILED', 'error' => $why, 'finished_at' => CarbonImmutable::now()]);
    }

    public function claim(string $readId, DateTimeImmutable $deadBefore): ?Read
    {
        // The column keeps whole seconds: the moment returned is the one stored.
        $startedAt = CarbonImmutable::now()->startOfSecond();

        try {
            $row = $this->db->transaction(function () use ($readId, $deadBefore, $startedAt): ?stdClass {
                $row = $this->db->table(self::TABLE)
                    ->where('id', $readId)
                    ->where(static fn (Builder $claimable) => $claimable->where('state', 'QUEUED')
                        ->orWhere(static fn (Builder $dead) => $dead->where('state', 'RUNNING')->where('started_at', '<', $deadBefore)))
                    ->lockForUpdate()
                    ->first(['id', 'store_id', 'kind', 'codes']);

                if (! $row instanceof stdClass) {
                    return null;
                }

                $this->db->table(self::TABLE)->where('id', $readId)->update(['state' => 'RUNNING', 'started_at' => $startedAt]);

                return $row;
            });
        } catch (UniqueConstraintViolationException) {
            // Another read of the store runs: this one waits its turn (startNext).
            return null;
        }

        if (! $row instanceof stdClass) {
            return null;
        }

        /** @var list<string>|null $codes */
        $codes = $row->codes === null ? null : json_decode((string) $row->codes, true, flags: JSON_THROW_ON_ERROR);

        return new Read((string) $row->id, (string) $row->store_id, ReadKind::from((string) $row->kind), $codes, $startedAt->toDateTimeImmutable());
    }

    public function stale(StoreId $store, DateTimeImmutable $runningSince, string $except): array
    {
        return array_values(array_map('strval', $this->db->table(self::TABLE)
            ->where('store_id', $store->value)
            ->where('state', 'RUNNING')
            ->where('started_at', '<', $runningSince)
            ->where('id', '<>', $except)
            ->orderBy('id')
            ->pluck('id')
            ->all()));
    }

    public function failIfStale(string $readId, DateTimeImmutable $runningSince, string $why): bool
    {
        return $this->db->table(self::TABLE)->where('id', $readId)->where('state', 'RUNNING')->where('started_at', '<', $runningSince)->update([
            'state' => 'FAILED',
            'error' => mb_substr($why, 0, 1000),
            'finished_at' => CarbonImmutable::now(),
        ]) > 0;
    }

    public function isRunning(string $readId): bool
    {
        return $this->db->table(self::TABLE)->where('id', $readId)->where('state', 'RUNNING')->exists();
    }

    public function requeue(string $readId): void
    {
        try {
            $this->db->transaction(fn () => $this->db->table(self::TABLE)->where('id', $readId)->where('state', 'RUNNING')->update(['state' => 'QUEUED', 'started_at' => null]));
        } catch (UniqueConstraintViolationException) {
            // A read of the same kind waits already: it covers this one, which is superseded.
            $this->fail($readId, ReadFailure::Superseded->value);
            $store = $this->storeOf($readId);

            if ($store !== null) {
                $this->startNext(StoreId::fromString($store));
            }
        }
    }

    public function finish(string $readId, int $pricesChanged, int $stockChanged, int $skipped): bool
    {
        return $this->db->table(self::TABLE)->where('id', $readId)->where('state', 'RUNNING')->update([
            'state' => 'DONE',
            'prices_changed' => $pricesChanged,
            'stock_changed' => $stockChanged,
            'skipped' => $skipped,
            'finished_at' => CarbonImmutable::now(),
        ]) === 1;
    }

    public function runningSince(string $readId): ?DateTimeImmutable
    {
        $started = $this->db->table(self::TABLE)->where('id', $readId)->where('state', 'RUNNING')->value('started_at');

        return $started === null ? null : CarbonImmutable::parse((string) $started)->toDateTimeImmutable();
    }

    public function fail(string $readId, string $why): bool
    {
        return $this->db->table(self::TABLE)->where('id', $readId)->whereIn('state', ['QUEUED', 'RUNNING'])->update([
            'state' => 'FAILED',
            'error' => mb_substr($why, 0, 1000),
            'finished_at' => CarbonImmutable::now(),
        ]) > 0;
    }

    public function startNext(StoreId $store): void
    {
        $next = $this->db->table(self::TABLE)->where('store_id', $store->value)->where('state', 'QUEUED')->orderBy('queued_at')->orderBy('id')->value('id');

        if ($next !== null) {
            ReadStoreJob::dispatch((string) $next)->afterCommit();
        }
    }

    public function pruneFinishedBefore(DateTimeImmutable $before): int
    {
        $deleted = 0;

        // In batches, their lines and records going with each: a backlog never holds the tables at once.
        do {
            $batch = $this->db->table(self::TABLE)
                ->whereIn('id', $this->db->table(self::TABLE)->select('id')->whereIn('state', ['DONE', 'FAILED'])->where('finished_at', '<', $before)->limit(1000))
                ->delete();
            $deleted += $batch;
        } while ($batch === 1000);

        return $deleted;
    }

    /**
     * The waiting read of the kind takes the new codes, under its row lock, unless they would pass
     * MOST_WAITING_CODES; its id, or null when none waits or it is full.
     *
     * @param  list<string>  $codes
     */
    private function mergeCodes(StoreId $store, ReadKind $kind, array $codes): ?string
    {
        return $this->db->transaction(function () use ($store, $kind, $codes): ?string {
            $waiting = $this->db->table(self::TABLE.' as r')
                ->where('r.store_id', $store->value)
                ->where('r.kind', $kind->value)
                ->where('r.state', 'QUEUED')
                ->select('r.id')
                ->selectRaw('(SELECT jsonb_agg(DISTINCT code ORDER BY code) FROM jsonb_array_elements_text(r.codes || ?::jsonb) AS code) AS codes', [json_encode($codes, JSON_THROW_ON_ERROR)])
                ->lockForUpdate()
                ->first();

            if (! $waiting instanceof stdClass || $waiting->codes === null
                || count((array) json_decode((string) $waiting->codes, true, flags: JSON_THROW_ON_ERROR)) > self::MOST_WAITING_CODES) {
                return null;
            }

            $this->db->table(self::TABLE)->where('id', $waiting->id)->update(['codes' => $waiting->codes]);

            return (string) $waiting->id;
        });
    }

    public function storeOf(string $readId): ?string
    {
        $store = $this->db->table(self::TABLE)->where('id', $readId)->value('store_id');

        return $store === null ? null : (string) $store;
    }
}
