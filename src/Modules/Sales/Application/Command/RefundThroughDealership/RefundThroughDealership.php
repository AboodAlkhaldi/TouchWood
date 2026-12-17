<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Command\RefundThroughDealership;

/**
 * "Refund through the dealership" (changes-2026-12.md §3.6 #2, owner 2026-12-17, R2-11 (a)): the amount the customer and
 * the dealership settled, as a decimal in the order's currency, the day, an optional note, the form's request id.
 */
final readonly class RefundThroughDealership
{
    public function __construct(
        public string $orderId,
        public string $amount,
        public string $happenedOn,
        public ?string $note,
        public string $requestId,
    ) {}
}
