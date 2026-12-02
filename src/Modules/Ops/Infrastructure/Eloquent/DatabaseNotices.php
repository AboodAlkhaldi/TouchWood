<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use LogicException;
use Modules\Ops\Domain\Model\BroadcastStatus;
use Modules\Ops\Domain\Model\Notice;
use Modules\Ops\Domain\Repository\Notices;
use Modules\Ops\Domain\ValueObject\WrittenText;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/** `Notices` in SQL (ops.md §5: `ops.notices`). */
final readonly class DatabaseNotices implements Notices
{
    private const array COLUMNS = ['id', 'store_id', 'title_ar', 'title_en', 'body_ar', 'body_en', 'link', 'by_bell', 'by_email', 'status', 'send_at', 'created_by', 'created_at', 'updated_at', 'started_at', 'bell_count', 'email_count', 'failed_count', 'segment_id', 'finished_at'];

    /** Ids a query, far under PostgreSQL's 65,535 parameters. */
    private const int IDS_A_QUERY = 1000;

    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function add(Notice $notice): void
    {
        $this->db->table('ops.notices')->insert([
            'id' => $notice->id,
            'store_id' => $notice->store->value,
            ...self::written($notice),
            'created_by' => $notice->createdBy,
            'created_at' => Moment::of($notice->createdAt),
        ]);
    }

    public function find(string $id): ?Notice
    {
        $row = $this->db->table('ops.notices')->where('id', strtolower($id))->first(self::COLUMNS);

        return $row instanceof stdClass ? self::notice($row) : null;
    }

    public function lock(string $id): ?Notice
    {
        $row = $this->db->table('ops.notices')->where('id', strtolower($id))->lockForUpdate()->first(self::COLUMNS);

        return $row instanceof stdClass ? self::notice($row) : null;
    }

    public function update(Notice $notice): void
    {
        $this->db->table('ops.notices')->where('id', $notice->id)->update(self::written($notice));
    }

    public function page(StoreId $store, ?string $afterId, int $limit): array
    {
        $query = $this->db->table('ops.notices')->where('store_id', $store->value);

        if ($afterId !== null) {
            // The cursor is one of the store's own notices; anything else ends the list.
            $cursor = $this->db->table('ops.notices')->where('id', strtolower($afterId))->where('store_id', $store->value)->first(['created_at', 'id']);

            if (! $cursor instanceof stdClass) {
                return [];
            }

            $query->whereRowValues(['created_at', 'id'], '<', [(string) $cursor->created_at, (string) $cursor->id]);
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get(self::COLUMNS)->all();

        return array_map(self::notice(...), $rows);
    }

    public function drafts(StoreId $store, ?string $afterId, int $limit): array
    {
        $query = $this->db->table('ops.notices')->where('ops.notices.store_id', $store->value)->where('ops.notices.status', 'DRAFT');

        if ($afterId !== null) {
            // The cursor read in the same query: no such draft, no rows.
            $query->crossJoinSub(
                $this->db->table('ops.notices')->where('id', strtolower($afterId))->where('store_id', $store->value)->where('status', 'DRAFT')->select(['created_at', 'id']),
                'cursor',
            )->whereRaw('(ops.notices.created_at, ops.notices.id) < (cursor.created_at, cursor.id)');
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('ops.notices.created_at')->orderByDesc('ops.notices.id')->limit(max(1, min($limit, 100)))
            ->get(array_map(static fn (string $column): string => "ops.notices.{$column}", self::COLUMNS))->all();

        return array_map(self::notice(...), $rows);
    }

    public function named(StoreId $store, array $ids): array
    {
        $ids = array_values(array_unique(array_map(strtolower(...), $ids)));

        if ($ids === []) {
            return [];
        }

        /** @var list<stdClass> $rows */
        $rows = $this->db->table('ops.notices')->where('store_id', $store->value)->whereIn('id', $ids)->get(self::COLUMNS)->all();

        return array_map(self::notice(...), $rows);
    }

    public function startDue(DateTimeImmutable $now): array
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException('Due notices are started inside a transaction: a second run must wait on their locks, then find them started.');
        }

        $at = Moment::of($now);
        $ids = array_values(array_map(strval(...), $this->db->table('ops.notices')->where('status', 'SCHEDULED')->where('send_at', '<=', $at)->lockForUpdate()->pluck('id')->all()));

        foreach (array_chunk($ids, self::IDS_A_QUERY) as $chunk) {
            $this->db->table('ops.notices')->whereIn('id', $chunk)->update(['status' => 'SENDING', 'started_at' => $at]);
        }

        return $ids;
    }

    /** @return array<string, mixed> */
    private static function written(Notice $notice): array
    {
        return [
            'title_ar' => $notice->text->titleAr,
            'title_en' => $notice->text->titleEn,
            'body_ar' => $notice->text->bodyAr,
            'body_en' => $notice->text->bodyEn,
            'link' => $notice->text->link,
            'by_bell' => $notice->byBell,
            'by_email' => $notice->byEmail,
            'status' => $notice->status->value,
            'send_at' => $notice->sendAt === null ? null : Moment::of($notice->sendAt),
            'updated_at' => Moment::of($notice->updatedAt),
            'started_at' => $notice->startedAt === null ? null : Moment::of($notice->startedAt),
            'segment_id' => $notice->segmentId,
        ];
    }

    private static function notice(stdClass $row): Notice
    {
        return new Notice(
            (string) $row->id,
            StoreId::fromString((string) $row->store_id),
            WrittenText::of((string) $row->title_ar, (string) $row->title_en, (string) $row->body_ar, (string) $row->body_en, $row->link === null ? null : (string) $row->link),
            (bool) $row->by_bell,
            (bool) $row->by_email,
            BroadcastStatus::from((string) $row->status),
            $row->send_at === null ? null : self::at($row->send_at),
            (string) $row->created_by,
            self::at($row->created_at),
            self::at($row->updated_at),
            $row->started_at === null ? null : self::at($row->started_at),
            (int) $row->bell_count,
            (int) $row->email_count,
            (int) $row->failed_count,
            $row->segment_id === null ? null : (string) $row->segment_id,
            $row->finished_at === null ? null : self::at($row->finished_at),
        );
    }

    private static function at(mixed $value): DateTimeImmutable
    {
        return CarbonImmutable::parse((string) $value)->toDateTimeImmutable();
    }
}
