<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Modules\Platform\Public\Dto\MoneyData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One dealership's money on the Dealerships report (changes-2026-12.md §3.8 #2), or the store's total of them. */
#[TypeScript]
final class DealershipMoneyRowData extends Data
{
    public function __construct(
        /** Content's partner id; null for Unassigned and for the total. */
        public ?string $partnerId,
        public string $name,
        public int $orders,
        public MoneyData $ordersTotal,
        public MoneyData $paidTo,
        public MoneyData $refundsThrough,
    ) {}
}
