<?php

declare(strict_types=1);

namespace Modules\Shipping\Presentation\Http\Resource;

use Modules\Platform\Public\Dto\MoneyData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dealership's Money block on its page (changes-2026-12.md §3.8 #1, owner 2026-12-17): over the days chosen (`from` to
 * `to`, both included, the store's own days - this month so far to start with), its orders that count and their totals,
 * what it was paid and the refunds through it. Read from the orders' module (`DealershipMoney`).
 */
#[TypeScript]
final class DealershipMoneyData extends Data
{
    public function __construct(
        public string $from,
        public string $to,
        /** Today in the store, the last day that may be chosen. */
        public string $today,
        public int $orders,
        public MoneyData $ordersTotal,
        public MoneyData $paidTo,
        public MoneyData $refundsThrough,
        /** The store's zone: its days are read in it. */
        public string $timezone,
    ) {}
}
