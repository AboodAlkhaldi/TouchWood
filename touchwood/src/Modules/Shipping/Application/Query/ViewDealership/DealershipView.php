<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Query\ViewDealership;

use Modules\Content\Public\Dto\DealershipPartnerDto;
use Modules\Shipping\Application\Query\PlaceRow;
use Modules\Shipping\Domain\Model\DealershipOrderSide;
use Modules\Shipping\Public\Enums\DeliveryMode;

/**
 * A dealership's Orders page (changes-2026-12.md §3.3, P8): Content's partner, its order side (null until set up), its areas
 * by fee - the fee groups by amount, then the areas with no fee ("agreed") - and the store's mode.
 */
final readonly class DealershipView
{
    /**
     * @param  list<array{feeMinor: int|null, places: list<PlaceRow>}>  $groups
     */
    public function __construct(
        public DealershipPartnerDto $partner,
        public ?DealershipOrderSide $orderSide,
        public array $groups,
        public DeliveryMode $mode,
    ) {}
}
