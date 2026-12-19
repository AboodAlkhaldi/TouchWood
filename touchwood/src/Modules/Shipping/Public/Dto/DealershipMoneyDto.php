<?php

declare(strict_types=1);

namespace Modules\Shipping\Public\Dto;

use Shared\Domain\ValueObject\Money;

/** One dealership's money over some days (`DealershipMoney`; changes-2026-12.md §3.8 #1), in the store's currency. */
final readonly class DealershipMoneyDto
{
    public function __construct(
        /** Its orders placed in the days that count (never cancelled, rejected or come back), and their totals. */
        public int $orders,
        public Money $ordersTotal,
        /** Marked paid to it, and refunded through it, on the days. */
        public Money $paidTo,
        public Money $refundsThrough,
    ) {}
}
