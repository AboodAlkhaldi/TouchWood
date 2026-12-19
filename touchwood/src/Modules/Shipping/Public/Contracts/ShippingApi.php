<?php

declare(strict_types=1);

namespace Modules\Shipping\Public\Contracts;

use Modules\Shipping\Public\Dto\BoxSuggestionDto;
use Modules\Shipping\Public\Dto\CarrierDto;
use Modules\Shipping\Public\Dto\DealershipDto;
use Modules\Shipping\Public\Dto\ParcelLineDto;
use Modules\Shipping\Public\Dto\ShippingDestinationDto;
use Modules\Shipping\Public\Dto\ShippingQuoteDto;
use Modules\Shipping\Public\Enums\DeliveryMode;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;

/**
 * What Sales asks Shipping (shipping.md §2.1; replaces the provisional `options` Sales declared in
 * sales.md §2.4). Shipping's own types only (handoff §4.4: Shipping → Platform, Catalog).
 */
interface ShippingApi
{
    /**
     * Where the address stands for this store, and the carriers that serve it with their fees for an
     * order of this goods total - after the coupon and the points, before shipping and VAT (§1.5).
     */
    public function quote(StoreId $store, ShippingDestinationDto $to, Money $goodsTotal): ShippingQuoteDto;

    /** One carrier as it is now, any store's - null once it is deleted. */
    public function carrier(string $carrierId): ?CarrierDto;

    /**
     * The store's carriers, switched-on ones first, each country's in their order (§9.1 S17).
     *
     * @return list<CarrierDto>
     */
    public function carriers(StoreId $store): array;

    /** The carrier's tracking link for this number, or null when it has no pattern or is gone (§1.3). */
    public function trackingLink(string $carrierId, string $trackingNumber): ?string;

    /**
     * The box suggested for an order's sizes, or "pack by hand" with why - null when the store has no
     * switched-on box (§1.7). Worked out when it is shown, never stored; it changes no price.
     *
     * @param  list<ParcelLineDto>  $lines
     */
    public function suggestBox(StoreId $store, array $lines): ?BoxSuggestionDto;

    /**
     * How the store delivers now (changes-2026-12.md §3.2): by carriers, or by dealerships, which then replace the carriers
     * at checkout. One query.
     */
    public function deliveryMode(StoreId $store): DeliveryMode;

    /**
     * Which of these stores deliver by dealerships now (changes-2026-12.md §3.8 #3: the admin home's All / Site /
     * Dealerships), their ids lower-cased. One query, however many stores.
     *
     * @param  list<StoreId>  $stores
     * @return list<string>
     */
    public function dealershipStores(array $stores): array;

    /**
     * "Dealership orders: staff contact only" (§3.6): on, a dealership order's only way to pay is Staff contact and its
     * money goes to the dealership (`money_to = DEALERSHIP`); off, the store's ways to pay apply and the money comes to
     * us. Meant for a store in dealerships mode; read once at placing (P13). One query.
     */
    public function staffContactOnly(StoreId $store): bool;

    /**
     * The switched-on dealership serving the address (§3.4 #1, Q18 (a)): the one serving its city, else the one serving its
     * region (P26), with its fee for that area - null when none is set, "agreed with the dealership" (R2-6 (a)). Null when
     * no switched-on dealership serves either (§3.4 #4: "Delivery to be arranged"). A partner Content no longer has as a
     * dealership of the store is passed over. Two queries at most.
     */
    public function dealershipFor(StoreId $store, ?string $regionPlaceId, ?string $cityPlaceId): ?DealershipDto;

    /**
     * A dealership of the store with its order side, on or off, for the order screens (§3.7): no area, no fee. Null for a
     * partner that is no dealership of the store, or whose order side is not set up. Two queries.
     */
    public function dealership(StoreId $store, string $partnerId): ?DealershipDto;

    /**
     * The store's switched-on dealerships with their order side, by name in the language - what staff may assign an order
     * to (changes-2026-12.md §3.4 #4, §3.7): no area, no fee. Two queries, whatever their number.
     *
     * @return list<DealershipDto>
     */
    public function dealerships(StoreId $store, string $locale): array;
}
