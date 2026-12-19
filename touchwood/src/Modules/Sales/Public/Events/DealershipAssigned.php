<?php

declare(strict_types=1);

namespace Modules\Sales\Public\Events;

use DateTimeImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Staff assigned the dealership of a dealership order, or changed it, before it was handed over (changes-2026-12.md §3.4 #4,
 * §3.5 #1, §3.7): `partnerId` is the dealership now, `previousPartnerId` the one before (null for an order placed "to be
 * arranged"). Ops tells the new one the order is theirs and the previous one to stop (ops.md §1.12, D1 and D2). The same
 * dealership again publishes nothing.
 *
 * Ids only, through the outbox, after commit (sales.md §6).
 */
final readonly class DealershipAssigned implements ShouldDispatchAfterCommit
{
    public function __construct(
        public string $eventId,
        public string $orderId,
        public string $storeId,
        public string $customerId,
        public string $partnerId,
        public ?string $previousPartnerId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
