<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Eloquent;

use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Modules\Ops\Domain\Repository\OpsLog;

/** `OpsLog` in SQL (ops.md §5): each table's rows made before the moment go, on its age index. */
final readonly class DatabaseOpsLog implements OpsLog
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function prune(DateTimeImmutable $before): array
    {
        $at = Moment::of($before);

        return $this->db->transaction(fn (): array => [
            'inbox_entries' => $this->db->table('ops.inbox_entries')->where('created_at', '<', $at)->delete(),
            'sent_messages' => $this->db->table('ops.sent_messages')->where('created_at', '<', $at)->delete(),
            'handled_events' => $this->db->table('ops.handled_events')->where('handled_at', '<', $at)->delete(),
        ]);
    }

    public function pruneWritten(DateTimeImmutable $before, DateTimeImmutable $unconfirmedBefore): array
    {
        $at = Moment::of($before);
        $unconfirmedAt = Moment::of($unconfirmedBefore);

        return $this->db->transaction(fn (): array => [
            'staff_messages' => $this->db->table('ops.staff_messages')->where('created_at', '<', $at)->whereIn('status', ['SENT', 'FAILED'])->delete(),
            'notices' => $this->db->table('ops.notices')->where('created_at', '<', $at)->whereIn('status', ['SENT', 'CANCELLED', 'FAILED'])->delete(),
            'unconfirmed_guests' => $this->db->table('ops.subscribers')->whereNull('confirmed_at')->where('kind', 'GUEST')->where('created_at', '<', $unconfirmedAt)->delete(),
        ]);
    }
}
