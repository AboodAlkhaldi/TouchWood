<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Contracts\StoreChoices;
use Modules\Platform\Public\Dto\MoneyData;
use Modules\Platform\Public\Dto\StoreDto;
use Modules\Sales\Application\Query\ListCarts\ListCarts;
use Modules\Sales\Application\Query\ListCarts\ListCartsHandler;
use Modules\Sales\Application\Query\SalesActions\SalesActionsForReader;
use Modules\Sales\Application\Query\Staff\CartMessageReach;
use Modules\Sales\Application\Query\Staff\StaffCartRow;
use Modules\Sales\Application\Query\ViewCustomerCarts\CustomerCartLine;
use Modules\Sales\Application\Query\ViewCustomerCarts\ViewCustomerCarts;
use Modules\Sales\Application\Query\ViewCustomerCarts\ViewCustomerCartsHandler;
use Modules\Sales\Application\SalesPermissions;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;

/**
 * The panel's Carts and the Cart section of the staff customer page (changes-2026-12.md §4.2), built from Sales's
 * `ListCarts` and `ViewCustomerCarts` - which authorize. Every amount written by the server in the store's currency,
 * every moment in UTC for the page to show in the store's zone. Message is offered only to a holder of Ops's
 * `ops.message.send_one` in the store (`CartMessageReach`).
 */
final readonly class StaffCartPages
{
    public function __construct(
        private Application $app,
        private PlatformApi $platform,
        private StoreChoices $choices,
        private CartMessageReach $reach,
        private SalesActionsForReader $actions,
    ) {}

    /**
     * @throws Unauthorized
     */
    public function list(?string $storeCode, ?string $after, ListCartsHandler $list): StaffCartsPageData
    {
        $offered = $this->choices->forJobs(SalesPermissions::CART_VIEW);
        $store = $this->choices->chosen($storeCode, SalesPermissions::CART_VIEW) ?? throw new Unauthorized(SalesPermissions::CART_VIEW);
        $page = $list->handle(new ListCarts($store->id, $after));

        return new StaffCartsPageData(
            array_map(fn (StaffCartRow $row): StaffCartRowData => new StaffCartRowData(
                $row->cartId, $row->customerId, $row->customerName, $row->accountType->value, $row->phone, $row->mayOpen, $row->lines, $row->pieces,
                $row->value === null ? null : $this->money($row->value, $store), self::moment($row->updatedAt),
            ), $page->carts),
            $page->next,
            strtolower($store->code),
            array_map(fn (StoreDto $option): SalesStoreData => new SalesStoreData(strtolower($option->code), $option->name->in($this->locale()), $option->isActive), $offered),
            $store->timezone,
            $this->reach->in($store->id),
        );
    }

    /**
     * @throws Unauthorized
     */
    public function customerSection(string $customerId, ViewCustomerCartsHandler $carts): CartsCustomerSectionData
    {
        $groups = [];
        foreach ($carts->handle(new ViewCustomerCarts($customerId, $this->locale())) as $cart) {
            $store = $this->platform->store(StoreId::fromString($cart->storeId));

            if ($store === null) {
                continue;
            }

            $groups[] = new StaffCustomerCartData(
                strtolower($store->code), $store->name->in($this->locale()), $store->isActive,
                array_map(fn (CustomerCartLine $line): StaffCartLineData => new StaffCartLineData(
                    $line->variantId, $line->name, $line->code, $line->mode, $line->quantity, $line->total === null ? null : $this->money($line->total, $store),
                ), $cart->lines),
                $cart->value === null ? null : $this->money($cart->value, $store),
                self::moment($cart->updatedAt), $cart->phone, $this->reach->in($store->id),
                // "Place an order" where the reader holds the job (changes-2026-12.md §4.3).
                $this->actions->forStore(StoreId::fromString($store->id))->mayPlaceForCustomer,
            );
        }

        return new CartsCustomerSectionData(strtolower($customerId), $groups);
    }

    private function money(Money $amount, StoreDto $store): MoneyData
    {
        try {
            return MoneyData::of($amount, $store, $this->locale());
        } catch (InvalidArgumentException) {
            return new MoneyData($amount->format($store->currencyExponent).' '.$amount->currencyCode, $amount->minorUnits);
        }
    }

    private static function moment(DateTimeImmutable $at): string
    {
        return $at->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.vP');
    }

    private function locale(): string
    {
        return $this->app->getLocale() === 'en' ? 'en' : 'ar';
    }
}
