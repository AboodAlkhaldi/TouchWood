<?php

declare(strict_types=1);

namespace Modules\Shipping\Presentation\Http\Resource;

use Illuminate\Contracts\Foundation\Application;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Contracts\StoreChoices;
use Modules\Platform\Public\Dto\MoneyData;
use Modules\Platform\Public\Dto\PlaceDto;
use Modules\Platform\Public\Dto\StoreDto;
use Modules\Shipping\Application\Query\ListDealerships\DealershipRow;
use Modules\Shipping\Application\Query\ListDealerships\ListDealerships;
use Modules\Shipping\Application\Query\ListDealerships\ListDealershipsHandler;
use Modules\Shipping\Application\Query\PlaceRow;
use Modules\Shipping\Application\Query\ViewDealership\ViewDealership;
use Modules\Shipping\Application\Query\ViewDealership\ViewDealershipHandler;
use Modules\Shipping\Application\ShippingPermissions;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;

/**
 * The Dealerships screens' data (changes-2026-12.md §3.2 #3, §3.3, P8), built from the dealership queries - which authorize
 * - and the area picker from Platform's own picker reads, one level at a time, as the carriers' price dialog (R3).
 */
final readonly class DealershipPages
{
    /** What opens the Dealerships screens of a store: viewing the carriers (P9), as Carriers. */
    public const array JOBS = [ShippingPermissions::CARRIERS_VIEW];

    /**
     * What opens a dealership's Orders tab and its area picker: managing the carriers (P9). The tab shows the order
     * emails and the staff-only notes, which a viewer of the list does not see.
     */
    public const array ORDERS_JOBS = [ShippingPermissions::CARRIERS_MANAGE];

    public function __construct(
        private Application $app,
        private StoreChoices $choices,
        private PlatformApi $platform,
    ) {}

    /**
     * The store's mode and its dealerships.
     *
     * @throws Unauthorized
     */
    public function list(?string $storeCode, ListDealershipsHandler $dealerships): DealershipsPage
    {
        [$store, $offered] = $this->store($storeCode);
        $locale = $this->locale();
        $read = $dealerships->handle(new ListDealerships($store->id, $locale));
        $mayManage = $this->may($store, ShippingPermissions::CARRIERS_MANAGE);

        return new DealershipsPage(
            array_map(static fn (DealershipRow $row): DealershipRowData => new DealershipRowData(
                $row->partner->id,
                $row->partner->name->ar,
                $row->partner->name->en,
                $row->partner->published,
                $row->orderSide !== null,
                // The emails are left out for a reader who may not open the Orders tab (P9).
                $mayManage ? ($row->orderSide['emails'] ?? []) : [],
                $row->orderSide['emailLocale'] ?? null,
                $row->orderSide['active'] ?? false,
                $row->orderSide['areas'] ?? 0,
            ), $read->rows),
            $read->mode->value,
            $read->staffContactOnly,
            $this->may($store, ShippingPermissions::MODE_MANAGE),
            $mayManage,
            $store->code,
            $store->name->in($locale),
            $store->isActive,
            array_map(static fn (StoreDto $each): StoreOptionData => new StoreOptionData($each->code, $each->name->in($locale), $each->isActive), $offered),
        );
    }

    /**
     * A dealership's Orders tab. A partner that is no dealership of the store is not found there.
     *
     * @throws Unauthorized
     */
    public function dealership(?string $storeCode, string $partnerId, ViewDealershipHandler $view): DealershipPage
    {
        [$store] = $this->store($storeCode, self::ORDERS_JOBS);
        $locale = $this->locale();
        $read = $view->handle(new ViewDealership($store->id, $partnerId, $locale));
        $side = $read->orderSide;

        return new DealershipPage(
            $read->partner->id,
            $read->partner->name->ar,
            $read->partner->name->en,
            $read->partner->phones,
            $read->partner->published,
            $side !== null,
            $side->emails ?? [],
            // A new order side's emails start in Arabic; staff choose English for a dealership that reads it.
            $side->emailLocale ?? 'ar',
            $side->active ?? true,
            $side->notes ?? '',
            $side->version ?? 0,
            array_map(fn (array $group): DealershipFeeGroupData => new DealershipFeeGroupData(
                $group['feeMinor'] === null ? null : MoneyData::of(Money::of($group['feeMinor'], $store->currencyCode), $store, $locale),
                array_map(static fn (PlaceRow $place): PricePlaceData => new PricePlaceData($place->id, $place->kind->value, $place->name->in($locale), $place->regionName?->in($locale), $place->retired), $group['places']),
            ), $read->groups),
            $this->countries($store, $locale),
            $this->may($store, ShippingPermissions::CARRIERS_MANAGE),
            $read->mode->value,
            $store->code,
            $store->name->in($locale),
            $store->currencySymbol($locale),
            $store->currencyExponent,
            route('content.admin.partners.edit', ['document' => $read->partner->id], false),
        );
    }

    /**
     * One level of the area picker: a country's regions (governorates), or a region's cities - never districts (§3.3).
     * Only a country the store ships to lists anything; the save refuses anything else anyway (`AreaNotAvailable`).
     *
     * @return list<PickPlaceData>
     *
     * @throws Unauthorized
     */
    public function pick(?string $storeCode, ?string $country, ?string $region): array
    {
        [$store] = $this->store($storeCode, self::ORDERS_JOBS);
        $locale = $this->locale();
        $other = $locale === 'ar' ? 'en' : 'ar';
        $countries = $this->platform->storeCountries(StoreId::fromString($store->id));
        $country = strtoupper(trim((string) $country));

        if (! in_array($country, $countries, true)) {
            return [];
        }

        $places = $region !== null ? $this->platform->cities(strtolower($region), $locale) : $this->platform->regions($country, $locale);

        return array_values(array_map(
            static fn (PlaceDto $place): PickPlaceData => new PickPlaceData($place->id, $place->name->in($locale), $place->name->in($other)),
            array_filter($places, static fn (PlaceDto $place): bool => $place->countryCode === $country),
        ));
    }

    /**
     * The store shown - the one asked for, else the first that is on among those where the reader may do these jobs.
     *
     * @param  list<string>  $jobs
     * @return array{0: StoreDto, 1: list<StoreDto>}
     *
     * @throws Unauthorized
     */
    private function store(?string $code, array $jobs = self::JOBS): array
    {
        $offered = $this->choices->forJobs(...$jobs);
        $chosen = null;

        foreach ($offered as $store) {
            if ($code === null ? $store->isActive : strtolower($store->code) === strtolower(trim($code))) {
                $chosen = $store;
                break;
            }
        }

        $chosen ??= $code === null ? ($offered[0] ?? null) : null;

        return [$chosen ?? throw new Unauthorized($jobs[0] ?? ShippingPermissions::CARRIERS_VIEW), $offered];
    }

    /** Whether the reader may do this in the store, asked of the stores offered (as CarrierPages). */
    private function may(StoreDto $store, string $permission): bool
    {
        foreach ($this->choices->forJobs($permission) as $each) {
            if ($each->id === $store->id) {
                return true;
            }
        }

        return false;
    }

    /**
     * The store's ship-to countries by name, its own first.
     *
     * @return list<CountryOptionData>
     */
    private function countries(StoreDto $store, string $locale): array
    {
        $codes = $this->platform->storeCountries(StoreId::fromString($store->id));
        $names = [];

        foreach ($this->platform->addressCountries($locale) as $country) {
            $names[$country->code] = $country->name->in($locale);
        }

        usort($codes, static fn (string $a, string $b): int => ($b === $store->countryCode) <=> ($a === $store->countryCode) ?: strcmp($names[$a] ?? $a, $names[$b] ?? $b));

        return array_map(static fn (string $code): CountryOptionData => new CountryOptionData($code, $names[$code] ?? $code), $codes);
    }

    /** The page's language: Arabic unless English. */
    private function locale(): string
    {
        return $this->app->getLocale() === 'en' ? 'en' : 'ar';
    }
}
