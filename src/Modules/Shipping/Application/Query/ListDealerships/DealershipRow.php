<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Query\ListDealerships;

use Modules\Content\Public\Dto\DealershipPartnerDto;

/**
 * A dealership of the store on the Dealerships page (changes-2026-12.md §3.2 #3): Content's partner, and its order side's
 * summary - null while none is set up.
 *
 * @phpstan-type Summary array{emails: list<string>, emailLocale: string, active: bool, areas: int}
 */
final readonly class DealershipRow
{
    /**
     * @param  Summary|null  $orderSide
     */
    public function __construct(
        public DealershipPartnerDto $partner,
        public ?array $orderSide,
    ) {}
}
