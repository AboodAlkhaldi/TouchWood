<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Command\HandToDealership;

/**
 * Staff marking a dealership order "Handed to the dealership" (changes-2026-12.md §3.7): what Ship is for a carrier order.
 */
final readonly class HandToDealership
{
    public function __construct(
        public string $orderId,
    ) {}
}
