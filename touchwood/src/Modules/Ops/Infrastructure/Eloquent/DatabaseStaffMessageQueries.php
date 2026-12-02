<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Ops\Application\Query\ListStaffMessages\StaffMessageQueries;
use Modules\Ops\Application\Query\ListStaffMessages\StaffMessageRow;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/** `StaffMessageQueries` in SQL (ops.md §5: `ops.staff_messages`). */
final readonly class DatabaseStaffMessageQueries implements StaffMessageQueries
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function page(StoreId $store, array $audiences, ?string $afterId, int $limit): array
    {
        $which = static fn (Builder $seen): Builder => $seen->where('store_id', $store->value)->whereIn('audience', $audiences);
        $query = $this->db->table('ops.staff_messages')->where($which);

        if ($afterId !== null) {
            // The cursor is a message this reader may see; anything else ends the list.
            $cursor = $this->db->table('ops.staff_messages')->where('id', strtolower($afterId))->where($which)->first(['created_at', 'id']);

            if (! $cursor instanceof stdClass) {
                return [];
            }

            $query->whereRowValues(['created_at', 'id'], '<', [(string) $cursor->created_at, (string) $cursor->id]);
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get()->all();

        return array_map(self::row(...), $rows);
    }

    private static function row(stdClass $row): StaffMessageRow
    {
        return new StaffMessageRow(
            (string) $row->id,
            (string) $row->store_id,
            (string) $row->sender_id,
            (string) $row->audience,
            $row->customer_id === null ? null : (string) $row->customer_id,
            $row->segment_id === null ? null : (string) $row->segment_id,
            (string) $row->title_ar,
            (string) $row->title_en,
            (string) $row->body_ar,
            (string) $row->body_en,
            (bool) $row->by_bell,
            (bool) $row->by_email,
            (string) $row->status,
            (int) $row->bell_count,
            (int) $row->email_count,
            (int) $row->failed_count,
            self::at($row->created_at),
            $row->finished_at === null ? null : self::at($row->finished_at),
        );
    }

    private static function at(mixed $value): DateTimeImmutable
    {
        return CarbonImmutable::parse((string) $value)->toDateTimeImmutable();
    }
}
