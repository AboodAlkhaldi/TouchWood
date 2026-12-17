<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Command\MarkPaidToDealership;

/**
 * "Paid to the dealership" (changes-2026-12.md §3.6 #1, owner 2026-12-17, R2-10 (a)): the amount the dealership confirmed
 * as a decimal in the order's currency - the balance owed to start with - the day, an optional note, the form's request id.
 */
final readonly class MarkPaidToDealership
{
    public function __construct(
        public string $orderId,
        public string $amount,
        public string $happenedOn,
        public ?string $note,
        public string $requestId,
    ) {}
}
