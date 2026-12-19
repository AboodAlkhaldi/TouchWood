<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Query\ListDealerships;

use Modules\Content\Public\Contracts\DealershipPartners;
use Modules\Shipping\Application\Dealership\DealershipChange;
use Modules\Shipping\Application\ShippingPermissions;
use Modules\Shipping\Domain\Exception\InvalidShippingInput;
use Modules\Shipping\Domain\Repository\DealershipRepository;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;

/**
 * The Dealerships page's read (changes-2026-12.md §3.2 #3): the store's mode and switch, and every partner of kind
 * Dealership with its order side - three queries, whatever their number. An order side whose partner is no dealership of
 * the store any more is not listed.
 */
final readonly class ListDealershipsHandler
{
    public const string PERMISSION = ShippingPermissions::CARRIERS_VIEW;

    public function __construct(
        private DealershipChange $change,
        private DealershipRepository $dealerships,
        private DealershipPartners $partners,
    ) {}

    /**
     * @throws InvalidShippingInput|Unauthorized
     */
    public function handle(ListDealerships $query): StoreDealerships
    {
        $store = $this->change->authorize(self::PERMISSION, $query->storeId);
        $mode = $this->dealerships->mode($store->id);
        $sides = $this->dealerships->summaries($store->id);

        return new StoreDealerships($mode['mode'], $mode['staffContactOnly'], array_map(
            static fn ($partner): DealershipRow => new DealershipRow($partner, $sides[$partner->id] ?? null),
            $this->partners->ofStore(StoreId::fromString($store->id), $query->locale),
        ));
    }
}
