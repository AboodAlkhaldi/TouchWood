<?php

declare(strict_types=1);

namespace Modules\Sales\Public\Dto;

use Shared\Domain\ValueObject\Money;

/**
 * **One dealership's money over some days** (`SalesReports::dealershipMoney`; changes-2026-12.md §3.8 #1, #2): its
 * orders placed in them that count (never cancelled, rejected or come back) and their totals as the customers pay them,
 * what was marked paid to it and the refunds recorded through it on those days (voided ones never). Its names as the
 * last of its orders keeps them. Only orders whose money goes to the dealership (`money_to = DEALERSHIP`). Test orders never.
 */
final readonly class DealershipMoneyDto
{
    public function __construct(
        /** Content's partner id; null for the orders whose money goes to a dealership with none assigned yet (Unassigned). */
        public ?string $partnerId,
        public string $nameAr,
        public string $nameEn,
        public int $orders,
        public Money $ordersTotal,
        public Money $paidTo,
        public Money $refundsThrough,
    ) {}
}
