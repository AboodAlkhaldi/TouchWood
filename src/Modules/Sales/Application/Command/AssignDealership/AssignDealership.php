<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Command\AssignDealership;

/**
 * Staff assigning a dealership to a dealership order, or changing it, until it is handed over (changes-2026-12.md §3.4 #4,
 * §3.7): one of the store's switched-on dealerships, by its partner id.
 */
final readonly class AssignDealership
{
    public function __construct(
        public string $orderId,
        public string $partnerId,
    ) {}
}
