<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Eloquent;

use Closure;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Ops\Domain\Model\InboxEntry;
use Modules\Ops\Domain\Repository\Inbox;
use Modules\Ops\Domain\ValueObject\InboxOwner;

/** `Inbox` in SQL (ops.md §5: `ops.inbox_entries`). Every change names the owner and their stores. */
final readonly class DatabaseInbox implements Inbox
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function add(InboxEntry $entry): void
    {
        $this->db->table('ops.inbox_entries')->insert([
            'id' => $entry->id,
            'customer_id' => $entry->customerId,
            'staff_id' => $entry->staffId,
            'store_id' => $entry->store->value,
            'kind' => $entry->kind->value,
            'title_ar' => $entry->titleAr,
            'title_en' => $entry->titleEn,
            'line_ar' => $entry->lineAr,
            'line_en' => $entry->lineEn,
            'link' => $entry->link,
            'read_at' => null,
            'created_at' => Moment::of($entry->createdAt),
        ]);
    }

    public function markRead(InboxOwner $owner, string $entryId, DateTimeImmutable $at): bool
    {
        $entry = $this->db->table('ops.inbox_entries')->where('id', $entryId)->where(self::owned($owner));

        if (! (clone $entry)->exists()) {
            return false;
        }

        $unread = $entry->whereNull('read_at');
        // GREATEST: a clock that steps back never writes a read before the entry was made.
        $unread->update(['read_at' => Moment::notBefore($unread, 'created_at', $at)]);

        return true;
    }

    public function markAllRead(InboxOwner $owner, DateTimeImmutable $at): int
    {
        $unread = $this->db->table('ops.inbox_entries')->where(self::owned($owner))->whereNull('read_at');

        return $unread->update(['read_at' => Moment::notBefore($unread, 'created_at', $at)]);
    }

    /**
     * The owner's own entries, in their stores - nothing else is ever read or changed: the condition to
     * nest in a query. No stores, no entries.
     *
     * @return Closure(Builder): Builder
     */
    public static function owned(InboxOwner $owner): Closure
    {
        $person = $owner->customerId !== null ? 'customer_id' : 'staff_id';
        $id = (string) ($owner->customerId ?? $owner->staffId);
        $stores = $owner->storeIds();

        return static fn (Builder $mine): Builder => $mine->where($person, $id)->whereIn('store_id', $stores);
    }
}
