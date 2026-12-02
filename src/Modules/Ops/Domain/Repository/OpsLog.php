<?php

declare(strict_types=1);

namespace Modules\Ops\Domain\Repository;

use DateTimeImmutable;

/**
 * What Ops keeps for twelve months (ops.md §5): inbox entries, sent messages, handled events; and what
 * staff wrote, with the guests who never confirmed a sign-up.
 */
interface OpsLog
{
    /**
     * Deletes the rows made before the moment.
     *
     * @return array{inbox_entries: int, sent_messages: int, handled_events: int} how many went from each
     */
    public function prune(DateTimeImmutable $before): array;

    /**
     * Deletes, in one transaction, the staff messages and notices made before the moment that are done
     * (sent, cancelled or failed), and the unconfirmed guests who signed up before the other moment.
     *
     * @return array{staff_messages: int, notices: int, unconfirmed_guests: int} how many went from each
     */
    public function pruneWritten(DateTimeImmutable $before, DateTimeImmutable $unconfirmedBefore): array;
}
