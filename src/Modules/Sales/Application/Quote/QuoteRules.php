<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Quote;

use Modules\Access\Public\Contracts\AccessApi;
use Modules\Access\Public\Dto\AddressDto;
use Modules\Access\Public\Dto\CustomerDto;
use Modules\Access\Public\Enums\AccountType;
use Modules\Access\Public\Enums\CustomerStatus;
use Modules\B2B\Public\Contracts\B2BApi;
use Modules\Catalog\Public\Contracts\CatalogApi;
use Modules\Catalog\Public\Enums\SaleMode;
use Modules\Inventory\Public\Contracts\InventoryApi;
use Modules\Payments\Public\Contracts\PaymentsApi;
use Modules\Payments\Public\Enums\PaymentAudience;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Enums\ShopperKind;
use Modules\Pricing\Public\Dto\CartLineDto;
use Modules\Promotions\Public\Contracts\PromotionsApi;
use Modules\Promotions\Public\Enums\Audience as PromotionsAudience;
use Modules\Sales\Application\SalesSettings;
use Modules\Sales\Domain\Exception\AddressNotUsable;
use Modules\Sales\Domain\Exception\MayNotOrder;
use Modules\Sales\Domain\Exception\NotForYourAccount;
use Modules\Sales\Domain\Exception\NotOrderable;
use Modules\Sales\Domain\Exception\TooManyWaitingOrders;
use Modules\Sales\Domain\Model\OrderDelivery;
use Modules\Sales\Domain\Repository\Orders;
use Modules\Sales\Public\Enums\OrderAudience;
use Modules\Sales\Public\Enums\WayToPay;
use Modules\Shipping\Public\Contracts\ShippingApi;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * The rules of a quote that can change in 15 minutes (sales.md §1.2 steps 1–3, 8, 11): who may order,
 * the orders already waiting, what may be bought, the address, the gift, the ways to pay. Checked on the cart's lines at checkout
 * and again on the quote's lines when the order is placed (§1.3 step 3). Reads only.
 */
final readonly class QuoteRules
{
    public function __construct(
        private PlatformApi $platform,
        private AccessApi $access,
        private B2BApi $b2b,
        private PaymentsApi $payments,
        private CatalogApi $catalog,
        private InventoryApi $inventory,
        private PromotionsApi $promotions,
        private Orders $orders,
        private ShippingApi $shipping,
    ) {}

    /**
     * The store on, the account may order, and a company approved here: `COMPANY`; an individual `PUBLIC`. Staff placing
     * for the customer (`$passEmail`, changes-2026-12.md §4.3) pass the email not verified - their tick is placing's to
     * ask - and nothing else of `customerMayOrder` (`blockers`).
     *
     * @throws MayNotOrder
     */
    public function audience(StoreId $store, string $customerId, bool $passEmail = false): OrderAudience
    {
        if ($passEmail) {
            $customer = $this->access->customer($customerId) ?? throw new MayNotOrder;

            if (array_filter($this->blockersOf($store, $customer, false), static fn (OrderBlocker $blocker): bool => ! $blocker->passable()) !== []) {
                throw new MayNotOrder;
            }

            return $customer->accountType === AccountType::Company ? OrderAudience::Company : OrderAudience::Public;
        }

        if (! ($this->platform->store($store)->isActive ?? false) || ! $this->access->customerMayOrder($customerId)) {
            throw new MayNotOrder;
        }

        if ($this->access->customer($customerId)?->accountType !== AccountType::Company) {
            return OrderAudience::Public;
        }

        return $this->b2b->isApproved($customerId, $store->value) ? OrderAudience::Company : throw new MayNotOrder;
    }

    /**
     * What stops the customer ordering in the store now (changes-2026-12.md §4.1, §4.3), for staff placing an order for them:
     * each `OrderBlocker` they have, in its order - the store off; the account blocked, deleting or anonymized; the phone not
     * accepted (`CustomerDto::phoneAccepted`: confirmed, or saved while `ACCESS_PHONE_WITHOUT_CODE` is on - exactly
     * `customerMayOrder`'s phone); the email not verified; a company not approved here; and, `$waiting` asked, as many orders
     * waiting as allowed. Null for no such customer.
     *
     * @return list<OrderBlocker>|null
     */
    public function blockers(StoreId $store, string $customerId, bool $waiting = true): ?array
    {
        $customer = $this->access->customer($customerId);

        return $customer === null ? null : $this->blockersOf($store, $customer, $waiting);
    }

    /** @return list<OrderBlocker> */
    private function blockersOf(StoreId $store, CustomerDto $customer, bool $waiting): array
    {
        $customerId = strtolower($customer->id);
        $found = [];
        $add = static function (bool $when, OrderBlocker $blocker) use (&$found): void {
            if ($when) {
                $found[] = $blocker;
            }
        };

        $add(! ($this->platform->store($store)->isActive ?? false), OrderBlocker::StoreOff);
        $add($customer->status !== CustomerStatus::Active, OrderBlocker::AccountBlocked);
        $add($customer->deletionScheduledFor !== null, OrderBlocker::AccountDeleting);
        $add($customer->anonymized, OrderBlocker::AccountAnonymized);
        $add($customer->phone === null || ! $customer->phoneAccepted, OrderBlocker::PhoneNotAccepted);
        $add(! $customer->emailVerified, OrderBlocker::EmailNotVerified);
        $add($customer->accountType === AccountType::Company && ! $this->b2b->isApproved($customerId, $store->value), OrderBlocker::CompanyNotApproved);
        $add($waiting && $this->waitingCount($store, $customerId) >= $this->waitingMost(), OrderBlocker::WaitingOrders);

        return $found;
    }

    /**
     * Fewer orders waiting for approval in the store than allowed — 3 unless an admin of every store
     * changed it (owner, 2026-10-28, answer 51). Placing checks it under `Orders::lockCustomer`.
     *
     * @throws TooManyWaitingOrders
     */
    public function waiting(StoreId $store, string $customerId): void
    {
        $most = $this->waitingMost();

        if ($this->waitingCount($store, $customerId) >= $most) {
            throw new TooManyWaitingOrders($most);
        }
    }

    /** The most orders a customer may have waiting for approval in a store (§1.10). */
    public function waitingMost(): int
    {
        return $this->platform->setting(SalesSettings::WAITING_ORDERS)->int();
    }

    /** The customer's orders in the store waiting for approval. */
    public function waitingCount(StoreId $store, string $customerId): int
    {
        return $this->orders->waitingCount($store->value, $customerId);
    }

    /**
     * Each line sold here in its mode, within its limits, open to the account, in stock — the pieces of a
     * size counted over both its modes; a wholesale line only for a company. An edit's stock is the hold's
     * to check (§1.7 step 7): `$stock` false leaves it out.
     *
     * @param  list<CartLineDto>  $lines
     *
     * @throws NotForYourAccount|NotOrderable
     */
    public function lines(StoreId $store, array $lines, OrderAudience $audience, bool $stock = true): void
    {
        if ($lines === []) {
            throw new NotOrderable;
        }

        $variantIds = array_values(array_unique(array_map(static fn (CartLineDto $line): string => $line->variantId, $lines)));
        $variants = $this->catalog->storeVariants($store, $variantIds);
        $notOrderable = [];
        $pieces = [];

        foreach ($lines as $line) {
            if ($line->mode === SaleMode::Wholesale && $audience !== OrderAudience::Company) {
                throw new NotForYourAccount;
            }

            $variant = $variants[$line->variantId] ?? null;
            [$least, $most] = $line->mode === SaleMode::Wholesale
                ? [$variant?->wholesaleMinimum, $variant?->wholesaleMaximum]
                : [$variant?->retailMinimum, $variant?->retailMaximum];

            if ($variant === null || ! $variant->isActive || ! $variant->orderable || $variant->notAvailableNow
                || ! in_array($line->mode, $variant->saleModes, true) || $line->quantity < ($least ?? 1) || ($most !== null && $line->quantity > $most)) {
                $notOrderable[] = $line->variantId;
            }

            $pieces[$line->variantId] = ($pieces[$line->variantId] ?? 0) + $line->quantity;
        }

        $productIds = array_values(array_unique(array_map(static fn ($variant): string => $variant->productId, $variants)));
        $open = $this->catalog->productsOpenTo($store, $audience === OrderAudience::Company ? ShopperKind::Company : ShopperKind::Individual, $productIds);

        if (array_diff($productIds, $open) !== []) {
            throw new NotForYourAccount;
        }

        $stocks = $stock ? $this->inventory->stock($store, $variantIds) : [];

        foreach ($stock ? $variantIds : [] as $variantId) {
            $held = $stocks[$variantId] ?? null;

            if ($held === null || ! $held->orderable || ($held->available !== null && $held->available < $pieces[$variantId])) {
                $notOrderable[] = $variantId;
            }
        }

        if ($notOrderable !== []) {
            throw new NotOrderable(array_values(array_unique($notOrderable)));
        }
    }

    /**
     * Only each line's own limits — its minimum and most in its mode (§1.7: a lowered line of an order).
     *
     * @param  list<CartLineDto>  $lines
     *
     * @throws NotOrderable
     */
    public function limits(StoreId $store, array $lines): void
    {
        $variants = $this->catalog->storeVariants($store, array_values(array_unique(array_map(static fn (CartLineDto $line): string => $line->variantId, $lines))));
        $notOrderable = [];

        foreach ($lines as $line) {
            $variant = $variants[$line->variantId] ?? null;
            [$least, $most] = $line->mode === SaleMode::Wholesale
                ? [$variant?->wholesaleMinimum, $variant?->wholesaleMaximum]
                : [$variant?->retailMinimum, $variant?->retailMaximum];

            if ($variant === null || $line->quantity < ($least ?? 1) || ($most !== null && $line->quantity > $most)) {
                $notOrderable[] = $line->variantId;
            }
        }

        if ($notOrderable !== []) {
            throw new NotOrderable(array_values(array_unique($notOrderable)));
        }
    }

    /**
     * One of the customer's addresses in this store, its format still accepted.
     *
     * @throws AddressNotUsable
     */
    public function address(StoreId $store, string $customerId, string $addressId): AddressDto
    {
        $address = Ulids::valid($addressId) ? $this->access->address($addressId) : null;

        if ($address === null || $address->customerId !== $customerId || $address->storeId !== $store->value || ! $address->isComplete) {
            throw new AddressNotUsable;
        }

        return $address;
    }

    /**
     * The ways to pay offered (§1.9; changes-2026-12.md §1.2, owner 2026-12-17): the store's switches for the
     * account type (`PUBLIC` reads the individuals' three, `COMPANY` the companies'), each way only while it can
     * also work - Online while the store's gateway takes payment, Bank transfer while the bank account is filled in
     * (a company here is an approved one: `audience` refuses any other). Staff contact while its switch is on, and
     * by itself whenever nothing else is offered, so no one is left without a way (Q3 (c)). Always in the order
     * Online, Bank transfer, Staff contact: checkout's first pick is the first (Q4 (a), P1). With nothing to pay
     * there is nothing to pay online.
     *
     * **An order whose money goes to the dealership** (`$moneyTo` DEALERSHIP: a dealerships store with "Dealership orders:
     * staff contact only" On, changes-2026-12.md §3.6) has Staff contact alone, for individuals and companies, over the
     * six switches: the customer pays the dealership's staff, not us.
     *
     * @return non-empty-list<WayToPay>
     */
    public function waysToPay(StoreId $store, OrderAudience $audience, bool $nothingToPay = false, string $moneyTo = OrderDelivery::TO_STORE): array
    {
        if ($moneyTo === OrderDelivery::TO_DEALERSHIP) {
            return [WayToPay::StaffContact];
        }

        $payer = $audience === OrderAudience::Public ? PaymentAudience::Individual : PaymentAudience::Company;
        $switches = $this->payments->waysSwitchedOn($store, $payer);
        $ways = [];

        if (! $nothingToPay && $switches->online && $this->payments->availability($store, $payer)->available) {
            $ways[] = WayToPay::Online;
        }

        if ($switches->transfer && $this->payments->bankAccount($store) !== null) {
            $ways[] = WayToPay::BankTransfer;
        }

        if ($switches->staff || $ways === []) {
            $ways[] = WayToPay::StaffContact;
        }

        return $ways;
    }

    /**
     * Who receives the order's money (changes-2026-12.md §3.6, P13): the dealership in a store delivering by dealerships with
     * "Dealership orders: staff contact only" On; the store otherwise. Read when quoting and again at placing, where it is
     * fixed on the order. One query, none by carriers.
     */
    public function moneyTo(StoreId $store, string $deliveryMode): string
    {
        return $deliveryMode === OrderDelivery::DEALERSHIPS && $this->shipping->staffContactOnly($store) ? OrderDelivery::TO_DEALERSHIP : OrderDelivery::TO_STORE;
    }

    /**
     * The highest level reached whose size is available as a gift after the order's own pieces of it.
     *
     * @param  list<CartLineDto>  $lines
     * @return array{?string, ?string} the level and its size
     */
    public function gift(StoreId $store, OrderAudience $audience, Money $goodsTotal, array $lines): array
    {
        $levels = $this->promotions->giftLevels($store, PromotionsAudience::from($audience->value), $goodsTotal);

        if ($levels === []) {
            return [null, null];
        }

        $stock = $this->inventory->stock($store, array_values(array_unique(array_map(static fn ($level): string => $level->variantId, $levels))));

        foreach ($levels as $level) {
            $own = array_sum(array_map(static fn (CartLineDto $line): int => $line->variantId === $level->variantId ? $line->quantity : 0, $lines));

            if (($stock[$level->variantId]->availableAsGift ?? 0) - $own >= 1) {
                return [$level->levelId, $level->variantId];
            }
        }

        return [null, null];
    }
}
