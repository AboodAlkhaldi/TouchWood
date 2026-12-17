<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Dealerships report (changes-2026-12.md §3.8 #2, owner 2026-12-17, R4-2 (c)): every dealership of the store side by
 * side over the days chosen (`from` to `to`, both included, the store's own days) - its orders that count and their
 * totals, what it was paid and the refunds through it - and their total.
 */
#[TypeScript]
final class DealershipsReportPage extends Data
{
    /**
     * @param  list<SalesStoreData>  $stores
     * @param  list<DealershipMoneyRowData>  $rows
     */
    public function __construct(
        public string $storeCode,
        public array $stores,
        public string $from,
        public string $to,
        /** Today in the store, the last day that may be chosen. */
        public string $today,
        public array $rows,
        public DealershipMoneyRowData $total,
        /** The store delivers by dealerships now; a carriers store lists only the dealerships it had. */
        public bool $byDealerships,
        /** The store's zone: its days are read in it. */
        public string $storeTimezone,
    ) {}
}
