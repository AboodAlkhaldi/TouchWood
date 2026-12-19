<?php

declare(strict_types=1);

namespace Modules\Ops\Application\DailyReport;

use Shared\Domain\ValueObject\Money;

/**
 * **The dealerships' money of a store's day** (changes-2026-12.md §3.8 #4, owner 2026-12-17, P16; ops.md §1.11 item 3): on
 * its own line, apart from the store's money received - the orders whose customers pay a dealership (`money_to =
 * DEALERSHIP`) placed that day that count, their revenue as `revenueByDay` counts it (net of the refunds asked that day
 * and completed, as the report's revenue), what the dealerships were marked paid and the refunds through them that day.
 * Only for a store with dealership orders or dealership money that day.
 */
final readonly class DealershipsMoney
{
    public function __construct(
        public int $orders,
        public Money $revenue,
        public Money $paidTo,
        public Money $refundsThrough,
    ) {}
}
