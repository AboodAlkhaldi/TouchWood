<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Command\SaveDealership;

use Modules\Content\Public\Contracts\DealershipPartners;
use Modules\Content\Public\Dto\DealershipPartnerDto;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Enums\PlaceKind;
use Modules\Shipping\Application\Dealership\DealershipChange;
use Modules\Shipping\Application\ShippingAudit;
use Modules\Shipping\Application\ShippingPermissions;
use Modules\Shipping\Domain\Exception\AreaNotAvailable;
use Modules\Shipping\Domain\Exception\AreaTaken;
use Modules\Shipping\Domain\Exception\DealershipChanged;
use Modules\Shipping\Domain\Exception\InvalidShippingInput;
use Modules\Shipping\Domain\Exception\NotADealership;
use Modules\Shipping\Domain\Model\DealershipOrderSide;
use Modules\Shipping\Domain\Repository\DealershipRepository;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * Saves a dealership's order side (changes-2026-12.md §3.3; shipping.md §1.8), under the carriers' manage permission in
 * its store (P9), inside the store's dealerships' lock:
 *
 * - only a partner of kind Dealership of this store has one (Content's read);
 * - its emails 1 to 3, its language, its notes (DealershipOrderSide);
 * - an area is a region (governorate) or a city of a country the store ships to, in use - a retired one stays only where
 *   it already is - and named once in the save;
 * - each area is one dealership's in the store (Q18 (a)): one another dealership serves is refused, naming it. An area
 *   still held by a partner that is no dealership of the store any more (deleted, or made a Partner) is freed;
 * - a city set here beside its region set on another is allowed, and wins there (P26);
 * - fees are grouped by amount; an area in no group is "agreed with the dealership" (R2-6 (a)).
 */
final readonly class SaveDealershipHandler
{
    public const string PERMISSION = ShippingPermissions::CARRIERS_MANAGE;

    /** The most areas one dealership may name: a whole country's cities and regions fit. */
    public const int MOST_AREAS = 10000;

    public function __construct(
        private DealershipChange $change,
        private DealershipRepository $dealerships,
        private DealershipPartners $partners,
        private PlatformApi $platform,
    ) {}

    /**
     * @throws AreaNotAvailable|AreaTaken|DealershipChanged|InvalidShippingInput|NotADealership|Unauthorized
     */
    public function handle(SaveDealership $command): void
    {
        $store = $this->change->authorize(self::PERMISSION, $command->storeId);
        $partnerId = strtolower(trim($command->partnerId));
        $areas = [];

        foreach ($command->groups as $group) {
            foreach ($group['places'] as $placeId) {
                $placeId = strtolower(trim($placeId));

                if (! Ulids::valid($placeId)) {
                    throw new AreaNotAvailable($placeId);
                }

                if (array_key_exists($placeId, $areas)) {
                    throw new InvalidShippingInput('areas', 'each area once');
                }

                $areas[$placeId] = $group['fee'];
            }
        }

        if (count($areas) > self::MOST_AREAS) {
            throw new InvalidShippingInput('areas', 'at most '.self::MOST_AREAS);
        }

        $this->change->run($store->id, function () use ($store, $command, $partnerId, $areas): array {
            $storeId = StoreId::fromString($store->id);
            $dealers = [];

            foreach ($this->partners->ofStore($storeId, 'en') as $partner) {
                $dealers[$partner->id] = $partner;
            }

            if (! isset($dealers[$partnerId])) {
                throw new NotADealership($partnerId);
            }

            $was = $this->dealerships->orderSide($store->id, $partnerId);

            if (($was === null ? 0 : $was->version) !== $command->seenVersion) {
                throw new DealershipChanged($partnerId);
            }

            $side = DealershipOrderSide::of($partnerId, $store->id, $command->emails, $command->emailLocale, $command->active, $command->notes, $areas, $command->seenVersion + 1);
            $this->checkAreas($store->id, $storeId, $partnerId, $areas, $was->areas ?? [], $dealers);
            $this->dealerships->save($side, $store->currencyCode, $this->change->staffId());

            return [null, [ShippingAudit::entry('dealership', $was === null ? 'created' : 'changed', $partnerId, $store->id, $was?->snapshot() ?? [], $side->snapshot())]];
        });
    }

    /**
     * @param  array<string, int|null>  $areas
     * @param  array<string, int|null>  $had  the areas it served before this save
     * @param  array<string, DealershipPartnerDto>  $dealers  the store's dealerships, by id
     *
     * @throws AreaNotAvailable|AreaTaken
     */
    private function checkAreas(string $storeId, StoreId $store, string $partnerId, array $areas, array $had, array $dealers): void
    {
        if ($areas === []) {
            return;
        }

        $ids = array_map(strval(...), array_keys($areas));
        $places = $this->platform->place($ids);
        $countries = $this->platform->storeCountries($store);

        foreach ($ids as $id) {
            $place = $places[$id] ?? null;

            if ($place === null
                || ! in_array($place->kind, [PlaceKind::Region, PlaceKind::City], true)
                || ! in_array($place->countryCode, $countries, true)
                || ($place->retired && ! array_key_exists($id, $had))) {
                throw new AreaNotAvailable($id);
            }
        }

        $freed = [];

        foreach ($this->dealerships->areaHolders($storeId) as $placeId => $holder) {
            if (! array_key_exists($placeId, $areas) || $holder === $partnerId) {
                continue;
            }

            $other = $dealers[$holder] ?? null;

            if ($other === null) {
                $freed[] = $placeId;

                continue;
            }

            throw new AreaTaken($placeId, $places[$placeId]->name->ar, $places[$placeId]->name->en, $other->name->ar, $other->name->en);
        }

        if ($freed !== []) {
            $this->dealerships->release($storeId, $freed);
        }
    }
}
