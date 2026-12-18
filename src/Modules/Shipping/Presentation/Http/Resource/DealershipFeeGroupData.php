<?php

declare(strict_types=1);

namespace Modules\Shipping\Presentation\Http\Resource;

use Modules\Platform\Public\Dto\MoneyData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dealership's areas with one delivery fee (changes-2026-12.md §3.3): the fee, or null for the areas with none -
 * "agreed with the dealership" (R2-6 (a)) - and its places, a region's with no "under", a city's under its region.
 */
#[TypeScript]
final class DealershipFeeGroupData extends Data
{
    /**
     * @param  list<PricePlaceData>  $places
     */
    public function __construct(
        public ?MoneyData $fee,
        public array $places,
    ) {}
}
