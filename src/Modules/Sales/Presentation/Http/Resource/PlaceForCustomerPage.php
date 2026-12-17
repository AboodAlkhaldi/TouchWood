<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Modules\Platform\Public\Dto\MoneyData;
use Modules\Platform\Public\Dto\ShopPolicyLinkData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * "Place an order" for a customer (changes-2026-12.md §4.3, owner 2026-12-17): the customer's cart in the store as it is,
 * their saved addresses (no new one), the blockers they have - each with its tick when staff may pass it, else a refusal -
 * and, once an address is chosen, the quote staff place: the delivery (the carriers serving it, cheapest first, or the
 * dealership by area), the ways to pay the store's switches give the customer, the totals - no coupon and no points (P18).
 * A quote refused (stock, prices, a blocker never passed) has its reason in place of the totals.
 */
#[TypeScript]
final class PlaceForCustomerPage extends Data
{
    /**
     * @param  list<CheckoutAddressData>  $addresses
     * @param  list<PlaceBlockerData>  $blockers
     * @param  list<CheckoutCarrierData>  $carriers  the carriers serving the address, cheapest first
     * @param  list<string>  $ways
     */
    public function __construct(
        public string $customerId,
        public string $customerName,
        /** The store's id, sent back with Place. */
        public string $storeId,
        public SalesStoreData $store,
        /** The cart's lines as they are, at today's prices; null with nothing in it. */
        public ?StaffCustomerCartData $cart,
        public array $addresses,
        public ?string $addressId,
        public array $blockers,
        /** The quote to place; null with no usable address, or refused (`refusal`). */
        public ?string $quoteId,
        public ?string $refusal,
        public array $carriers,
        public ?string $carrierId,
        /** No carrier serves the address: the fee is set by staff later, staff's contact only (§9.5 #2). */
        public bool $shippingPending,
        public ?CheckoutDealershipData $dealership,
        public array $ways,
        public ?string $way,
        public ?MoneyData $subtotal,
        public ?MoneyData $shipping,
        public ?MoneyData $vat,
        public ?MoneyData $total,
        /** The store's terms the staff member confirms the customer agreed to by phone, sent back with the tick. */
        public ?ShopPolicyLinkData $terms,
        public ?ShopPolicyLinkData $returns,
        public bool $testMode = false,
    ) {}
}
