<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Repository;

use Modules\Shipping\Domain\Model\DealershipOrderSide;
use Modules\Shipping\Public\Enums\DeliveryMode;

/**
 * Dealerships mode's storage (changes-2026-12.md §3.2, §3.3): a store's delivery mode and staff-contact switch, and each
 * dealership's order side with its areas and fee groups.
 */
interface DealershipRepository
{
    /** Holds every change of the store's mode and dealerships until the transaction ends. */
    public function lockStore(string $storeId): void;

    /**
     * The store's mode and "staff contact only": CARRIERS and off while nothing is stored.
     *
     * @return array{mode: DeliveryMode, staffContactOnly: bool}
     */
    public function mode(string $storeId): array;

    /**
     * Those of these stores whose mode is DEALERSHIPS, lower-cased.
     *
     * @param  list<string>  $storeIds
     * @return list<string>
     */
    public function dealershipStores(array $storeIds): array;

    public function saveMode(string $storeId, DeliveryMode $mode, bool $staffContactOnly, ?string $staffId): void;

    public function orderSide(string $storeId, string $partnerId): ?DealershipOrderSide;

    /**
     * An order side's own facts, without its areas: one query.
     *
     * @return array{emails: list<string>, emailLocale: string, active: bool}|null
     */
    public function facts(string $storeId, string $partnerId): ?array;

    /**
     * Every order side of the store with its area count, by partner id.
     *
     * @return array<string, array{emails: list<string>, emailLocale: string, active: bool, areas: int}>
     */
    public function summaries(string $storeId): array;

    /**
     * Every area of the store and the dealership holding it.
     *
     * @return array<string, string> place id => partner id
     */
    public function areaHolders(string $storeId): array;

    /**
     * Takes these areas off whichever dealerships hold them (a holder that is no dealership of the store any more).
     *
     * @param  list<string>  $placeIds
     */
    public function release(string $storeId, array $placeIds): void;

    /**
     * Deletes the order side, its fee groups and areas with it; what it was, or null when there was none.
     */
    public function remove(string $storeId, string $partnerId): ?DealershipOrderSide;

    /** Writes the order side whole - its areas and fee groups replaced - at its version. */
    public function save(DealershipOrderSide $side, string $currencyCode, ?string $staffId): void;

    /**
     * The active dealerships of the store serving the city or the region, the city's first (P26): at most two rows.
     *
     * @param  list<string>  $placeIds  the city's and the region's ids, most specific first
     * @return list<array{partnerId: string, placeId: string, emails: list<string>, emailLocale: string, feeMinor: int|null, currencyCode: string|null}>
     */
    public function serving(string $storeId, array $placeIds): array;
}
