<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The panel's Carts (changes-2026-12.md §4.2): one store's customers' carts, the last change first, and the next page's cursor. */
#[TypeScript]
final class StaffCartsPageData extends Data
{
    /**
     * @param  list<StaffCartRowData>  $carts
     * @param  list<SalesStoreData>  $stores
     */
    public function __construct(
        public array $carts,
        public ?string $next,
        public string $storeCode,
        public array $stores,
        public string $storeTimezone,
        /** Whether the reader holds `ops.message.send_one` in this store: only then is Message offered. */
        public bool $mayMessage,
    ) {}
}
