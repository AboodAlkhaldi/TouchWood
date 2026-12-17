<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Modules\Platform\Public\Dto\MoneyData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One store's block of the staff customer page's Cart section. */
#[TypeScript]
final class StaffCustomerCartData extends Data
{
    /**
     * @param  list<StaffCartLineData>  $lines
     */
    public function __construct(
        public string $storeCode,
        public string $storeName,
        public bool $storeOpen,
        public array $lines,
        public ?MoneyData $value,
        public string $updatedAt,
        public ?string $phone,
        public bool $mayMessage,
    ) {}
}
