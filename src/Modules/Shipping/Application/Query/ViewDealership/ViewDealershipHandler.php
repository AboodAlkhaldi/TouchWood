<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Query\ViewDealership;

use Collator;
use Modules\Content\Public\Contracts\DealershipPartners;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Shipping\Application\Dealership\DealershipChange;
use Modules\Shipping\Application\Query\PlaceRow;
use Modules\Shipping\Application\ShippingPermissions;
use Modules\Shipping\Domain\Exception\InvalidShippingInput;
use Modules\Shipping\Domain\Exception\NotADealership;
use Modules\Shipping\Domain\Repository\DealershipRepository;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;

/**
 * One dealership with its order side (changes-2026-12.md §3.3): a partner of kind Dealership of this store, else not found.
 * Its places and the places above them are read from Platform in two reads, each fee group's sorted by name.
 */
final readonly class ViewDealershipHandler
{
    /** A dealership's Orders tab shows its emails and staff-only notes: the carriers' managers' (P9). */
    public const string PERMISSION = ShippingPermissions::CARRIERS_MANAGE;

    public function __construct(
        private DealershipChange $change,
        private DealershipRepository $dealerships,
        private DealershipPartners $partners,
        private PlatformApi $platform,
    ) {}

    /**
     * @throws InvalidShippingInput|NotADealership|Unauthorized
     */
    public function handle(ViewDealership $query): DealershipView
    {
        $store = $this->change->authorize(self::PERMISSION, $query->storeId);
        $partnerId = strtolower(trim($query->partnerId));
        $partner = $this->partners->ofStore(StoreId::fromString($store->id), $query->locale, [$partnerId])[0] ?? throw new NotADealership($partnerId);
        $side = $this->dealerships->orderSide($store->id, $partnerId);
        $areas = $side->areas ?? [];
        $places = $areas === [] ? [] : $this->platform->place(array_map(strval(...), array_keys($areas)));
        $parents = $places === [] ? [] : $this->platform->place(PlaceRow::parentIds(array_values($places)));
        $collator = new Collator($query->locale === 'ar' ? 'ar' : 'en');
        $byFee = [];

        foreach ($areas as $placeId => $fee) {
            if (isset($places[(string) $placeId])) {
                // Keyed "fee:1500", never "1500", which PHP would turn into a number.
                $byFee[$fee === null ? 'agreed' : "fee:{$fee}"][] = PlaceRow::of($places[(string) $placeId], $parents);
            }
        }

        uksort($byFee, static fn (string $a, string $b): int => ($a === 'agreed') <=> ($b === 'agreed') ?: (int) substr($a, 4) <=> (int) substr($b, 4));
        $groups = [];

        foreach ($byFee as $fee => $rows) {
            usort($rows, static fn (PlaceRow $a, PlaceRow $b): int => (int) $collator->compare($a->name->in($query->locale), $b->name->in($query->locale)));
            $groups[] = ['feeMinor' => $fee === 'agreed' ? null : (int) substr($fee, 4), 'places' => $rows];
        }

        return new DealershipView($partner, $side, $groups, $this->dealerships->mode($store->id)['mode']);
    }
}
