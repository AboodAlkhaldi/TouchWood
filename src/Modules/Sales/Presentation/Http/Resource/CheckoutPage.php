<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Modules\Platform\Public\Dto\MoneyData;
use Modules\Platform\Public\Dto\ShopPolicyLinkData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * S5 - checkout (sales.md §4.1), one page over the quote `StartCheckout` worked out for what is chosen on it:
 * the address, the points, the way to pay. No quote while the account has no address it can use here.
 * Every amount the server's; a summary line with nothing in it is left for the page not to show (R2-15).
 */
#[TypeScript]
final class CheckoutPage extends Data
{
    /**
     * @param  list<CheckoutAddressData>  $addresses
     * @param  list<string>  $ways
     * @param  list<CheckoutCarrierData>  $carriers  the carriers serving the address, cheapest first
     */
    public function __construct(
        public ?string $quoteId,
        public array $addresses,
        public ?string $addressId,
        public string $audience,
        public ?string $couponCode,
        public ?string $couponName,
        public ?string $couponRefusal,
        public bool $usePoints,
        public ?int $pointsAsked,
        public int $pointsUsed,
        public int $pointsMostUsable,
        /** The store redeems any number up to the most (PARTIAL), or all or none (ALL_OR_NOTHING); null before points are asked. */
        public ?string $pointsMode,
        public ?string $pointsRefusal,
        public array $ways,
        /** The way chosen: the one asked for, else the first offered (changes-2026-12.md §1.2 #4); null with no quote. */
        public ?string $way,
        public ?BankData $bank,
        public ?MoneyData $subtotal,
        public ?MoneyData $savings,
        public ?MoneyData $coupon,
        public ?MoneyData $points,
        public ?MoneyData $shipping,
        public ?MoneyData $vat,
        public int $vatRateBasisPoints,
        public ?MoneyData $total,
        /** The free gift's product, when the order reaches a level. */
        public ?string $gift,
        public ?MoneyData $giftPrice,
        public int $earns,
        /** The account's verified phone, the one the courier calls (access.md amendment 89); null until verified. */
        public ?string $phone,
        /** No carrier serves the address: "Shipping: to be confirmed", the total before shipping, staff's contact only (§9.5 #2). */
        public bool $shippingPending = false,
        public array $carriers = [],
        /** The carrier picked: the customer's, else the cheapest. */
        public ?string $carrierId = null,
        /** The carrier asked for no longer serves the address: the cheapest was picked instead (gap 6.9). */
        public bool $carrierChanged = false,
        /** The address is in a country another of our stores serves: no quote, the customer picks another or orders there. */
        public ?CheckoutOtherStoreData $otherStore = null,
        /** The store's gateway is on and in Test: a Note says no real money is taken (payments.md §1.6, Q10). */
        public bool $testMode = false,
        /** A try that can still go through, on coming back (payments.md §4.2, Q8): no form, Pay out of reach. */
        public ?CheckoutTryData $payment = null,
        /**
         * The store's published Terms and Conditions, named by the tick above Place Order with a link to its page
         * (flags-2026-11.md S3.3), and sent back with the tick as the version shown; null: the store has none and
         * takes no orders - the button gives way to a line saying so.
         */
        public ?ShopPolicyLinkData $terms = null,
        /** Its Returns and Refunds policy; null: the sentence names the terms only. */
        public ?ShopPolicyLinkData $returns = null,
        /** A dealerships store: the dealership serving the address, or none (to be arranged); null by carriers (changes-2026-12.md §3.4). */
        public ?CheckoutDealershipData $dealership = null,
    ) {}
}
