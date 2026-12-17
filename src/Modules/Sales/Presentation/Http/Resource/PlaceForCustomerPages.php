<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use App\Http\FormErrors;
use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;
use Modules\Access\Public\Contracts\AccessApi;
use Modules\Access\Public\Dto\AddressDto;
use Modules\Payments\Public\Contracts\PaymentsApi;
use Modules\Platform\Public\Contracts\StoreChoices;
use Modules\Platform\Public\Dto\MoneyData;
use Modules\Platform\Public\Dto\ShopPolicyDto;
use Modules\Platform\Public\Dto\ShopPolicyLinkData;
use Modules\Platform\Public\Dto\StoreDto;
use Modules\Sales\Application\Checkout\CheckoutTerms;
use Modules\Sales\Application\Command\StartCheckout\StartCheckout;
use Modules\Sales\Application\Command\StartCheckout\StartCheckoutHandler;
use Modules\Sales\Application\Query\ViewCustomerCarts\ViewCustomerCartsHandler;
use Modules\Sales\Application\Quote\OrderBlocker;
use Modules\Sales\Application\Quote\QuoteRules;
use Modules\Sales\Application\Quote\QuoteView;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\WayToPayNotOffered;
use Modules\Sales\Public\Enums\WayToPay;
use Shared\Application\Unauthorized;
use Shared\Domain\Error\DomainError;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * The panel's "Place an order" for a customer (changes-2026-12.md §4.3), built from Sales's own: the cart as the staff
 * customer page's Cart section reads it (`ViewCustomerCarts`, `sales.cart.view` - the page is opened from that section),
 * the customer's saved addresses in the store, `QuoteRules::blockers`, and the quote `StartCheckout` builds for the
 * customer (`sales.order.place_for_customer`), which authorizes. Every amount written by the server in the store's
 * currency.
 */
final readonly class PlaceForCustomerPages
{
    public function __construct(
        private Application $app,
        private AccessApi $access,
        private StoreChoices $choices,
        private StaffCartPages $carts,
        private QuoteRules $rules,
        private CheckoutTerms $terms,
        private PaymentsApi $payments,
    ) {}

    /**
     * @throws Unauthorized
     */
    public function page(string $customerId, ?string $storeCode, ?string $addressId, ?string $carrierId, ?string $way, StartCheckoutHandler $start, ViewCustomerCartsHandler $cartsHandler): PlaceForCustomerPage
    {
        $permission = SalesPermissions::ORDER_PLACE_FOR_CUSTOMER;
        $store = $this->choices->chosen($storeCode, $permission) ?? throw new Unauthorized($permission);
        $storeId = StoreId::fromString($store->id);
        $customerId = strtolower(trim($customerId));
        $customer = Ulids::valid($customerId) ? $this->access->customer($customerId) : null;
        $visible = $this->access->customerViewStores();

        // A customer the reader may not see is no page: their addresses are theirs (access.md amendment 72(e)).
        if ($customer === null || $customer->anonymized
            || ($visible !== null && ! in_array(strtolower($customer->homeStoreId), array_map(static fn (StoreId $one): string => $one->value, $visible), true))) {
            throw new Unauthorized($permission);
        }

        $locale = $this->locale();
        $cart = null;

        foreach ($this->carts->customerSection($customerId, $cartsHandler)->stores as $block) {
            if ($block->storeCode === strtolower($store->code)) {
                $cart = $block;
            }
        }

        $addresses = $this->access->addresses($customerId, $store->id);
        $usable = array_values(array_filter($addresses, static fn (AddressDto $address): bool => $address->isComplete));
        $chosen = null;

        foreach ($usable as $address) {
            if ($address->id === $addressId) {
                $chosen = $address;
            }
        }

        // The default first, else the newest (Access lists them so), as checkout does.
        $chosen ??= $usable[0] ?? null;

        $blockers = array_map(static fn (OrderBlocker $blocker): PlaceBlockerData => new PlaceBlockerData($blocker->value, $blocker->passable()), $this->rules->blockers($storeId, $customerId) ?? []);
        $policies = $this->terms->current($storeId, $locale);
        $policyLink = static fn (?ShopPolicyDto $policy): ?ShopPolicyLinkData => $policy === null ? null : ShopPolicyLinkData::of(
            $policy, route('storefront.content.policy', ['store' => strtolower($store->code), 'locale' => $locale, 'slug' => $policy->slug]),
        );
        $quote = null;
        $refusal = null;

        if ($chosen !== null && $cart !== null) {
            try {
                $quote = $this->quote($start, $store->id, $customerId, $chosen, $carrierId, $way);
            } catch (Unauthorized $refused) {
                throw $refused;
            } catch (DomainError $refused) {
                $refusal = FormErrors::message($refused);
            }
        }

        $money = fn (Money $amount): MoneyData => $this->money($amount, $store);
        $totals = $quote?->totals;

        return new PlaceForCustomerPage(
            $customerId,
            trim($customer->firstName.' '.$customer->lastName),
            $store->id,
            new SalesStoreData(strtolower($store->code), $store->name->in($locale), $store->isActive),
            $cart,
            array_map(static fn (AddressDto $address): CheckoutAddressData => new CheckoutAddressData(
                $address->id, $address->label, $address->recipientName, $address->formatted, $address->isDefault, $address->isComplete,
            ), $addresses),
            $chosen?->id,
            $blockers,
            $quote?->id,
            $refusal,
            $quote === null ? [] : array_map(static fn (array $option): CheckoutCarrierData => new CheckoutCarrierData(
                $option['carrierId'], $locale === 'en' ? $option['nameEn'] : $option['nameAr'], $option['logoUrl'],
                $money(Money::of($option['fee'], $quote->totals->orderTotal->currencyCode)), $option['freeBecause'] !== null,
            ), $quote->shipping->options),
            $quote?->shipping->carrierId,
            $quote?->shipping->pending() ?? false,
            $quote !== null && $quote->shipping->byDealership() ? new CheckoutDealershipData(
                $quote->shipping->dealership === null ? null : ($locale === 'en' ? $quote->shipping->dealership['nameEn'] : $quote->shipping->dealership['nameAr']),
                $quote->shipping->dealership['phones'] ?? [],
                $quote->shipping->feeAgreed(),
                $quote->moneyTo === 'DEALERSHIP',
            ) : null,
            $quote === null ? [] : array_map(static fn (WayToPay $each): string => $each->value, $quote->waysToPay),
            $quote?->wayToPay->value,
            $totals === null ? null : $money($totals->grossSubtotal),
            $totals === null || $quote->shipping->pending() || $quote->shipping->feeAgreed() ? null : $money($totals->shipping),
            $totals === null ? null : $money($totals->vat),
            $totals === null ? null : $money($totals->orderTotal),
            $policyLink($policies['terms']),
            $policyLink($policies['returns']),
            $this->payments->inTestMode($storeId),
        );
    }

    /**
     * The quote for what the page chose: the way asked for, else the first offered - one no longer offered (a switch turned
     * off since) is no choice made.
     *
     * @throws DomainError
     */
    private function quote(StartCheckoutHandler $start, string $storeId, string $customerId, AddressDto $address, ?string $carrierId, ?string $way): QuoteView
    {
        $asked = WayToPay::tryFrom((string) $way);

        try {
            return $start->handle(new StartCheckout($storeId, $address->id, false, null, $asked?->value, $carrierId, $customerId));
        } catch (WayToPayNotOffered $notOffered) {
            if ($asked === null) {
                throw $notOffered;
            }

            return $start->handle(new StartCheckout($storeId, $address->id, false, null, null, $carrierId, $customerId));
        }
    }

    private function money(Money $amount, StoreDto $store): MoneyData
    {
        try {
            return MoneyData::of($amount, $store, $this->locale());
        } catch (InvalidArgumentException) {
            return new MoneyData($amount->format($store->currencyExponent).' '.$amount->currencyCode, $amount->minorUnits);
        }
    }

    private function locale(): string
    {
        return $this->app->getLocale() === 'en' ? 'en' : 'ar';
    }
}
