<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Modules\Platform\Public\Dto\MoneyData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A line of a customer's cart on the staff customer page: the product, its size's code, the sale mode, the pieces and the line's price today. */
#[TypeScript]
final class StaffCartLineData extends Data
{
    public function __construct(
        public string $variantId,
        public string $name,
        public string $code,
        /** RETAIL or WHOLESALE. */
        public string $mode,
        public int $quantity,
        public ?MoneyData $total,
    ) {}
}
