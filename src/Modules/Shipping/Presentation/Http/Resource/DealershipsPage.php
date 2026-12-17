<?php

declare(strict_types=1);

namespace Modules\Shipping\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Shipping › Dealerships (changes-2026-12.md §3.2 #3, §3.3, §3.6): at the top the store's delivery mode and "Dealership
 * orders: staff contact only" - changed by a Super Admin only (`mayChangeMode`), read-only for anyone else - then the
 * store's dealerships with their order side. In a carriers store the page says so and links to Carriers. `mayManage`
 * offers each dealership's Edit.
 */
#[TypeScript]
final class DealershipsPage extends Data
{
    /**
     * @param  list<DealershipRowData>  $dealerships
     * @param  list<StoreOptionData>  $stores
     */
    public function __construct(
        public array $dealerships,
        public string $deliveryMode,
        public bool $staffContactOnly,
        public bool $mayChangeMode,
        public bool $mayManage,
        public string $storeCode,
        public string $storeName,
        public bool $storeIsActive,
        public array $stores,
    ) {}
}
