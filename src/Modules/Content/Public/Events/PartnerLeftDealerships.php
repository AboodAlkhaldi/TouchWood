<?php

declare(strict_types=1);

namespace Modules\Content\Public\Events;

use DateTimeImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A partner stopped being a dealership of its store (changes-2026-12.md §3.3; content.md §1.13b): a Dealership deleted, or
 * saved as a Partner. Shipping drops its order side and frees its areas. Ids only, through the outbox, after commit.
 */
final readonly class PartnerLeftDealerships implements ShouldDispatchAfterCommit
{
    public function __construct(
        public string $eventId,
        public string $partnerId,
        public string $storeId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
