<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\ViewCustomerCarts;

use Carbon\CarbonImmutable;
use Modules\Access\Public\Contracts\AccessApi;
use Modules\Sales\Application\Order\SizeRecords;
use Modules\Sales\Application\Query\Staff\CartPricer;
use Modules\Sales\Application\Query\Staff\CartReads;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\InvalidSalesAttribute;
use Shared\Application\ActorContext;
use Shared\Application\ActorType;
use Shared\Application\Authorizer;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * **A customer's carts for the staff customer page** (changes-2026-12.md §4.2; sales.md §3 ViewCustomerCarts):
 * `sales.cart.view`, **only the carts of the stores where the reader holds it**, each with its lines at today's
 * prices, its value and its last change. A reader without the job in any store gets `Unauthorized` — the section
 * is not shown. A customer the reader may not see, an anonymized one, or no such customer reads as no carts
 * (the wishlist's rule). Read only.
 */
final readonly class ViewCustomerCartsHandler
{
    public const string PERMISSION = SalesPermissions::CART_VIEW;

    public function __construct(
        private Authorizer $authorizer,
        private ActorContext $actors,
        private AccessApi $access,
        private CartReads $reads,
        private CartPricer $pricer,
        private SizeRecords $sizes,
    ) {}

    /**
     * @return list<CustomerCart>
     *
     * @throws Unauthorized|InvalidSalesAttribute
     */
    public function handle(ViewCustomerCarts $query): array
    {
        $held = $this->authorizer->storesWith(self::PERMISSION);

        if ($held === [] || $this->actors->current()->type !== ActorType::Staff) {
            throw new Unauthorized(self::PERMISSION);
        }

        $locale = in_array($query->locale, ['ar', 'en'], true) ? $query->locale : throw new InvalidSalesAttribute('locale', 'ar or en');
        $customerId = strtolower(trim($query->customerId));
        $customer = Ulids::valid($customerId) ? $this->access->customer($customerId) : null;

        if ($customer === null || $customer->anonymized) {
            return [];
        }

        $visible = $this->access->customerViewStores();

        if ($visible !== null && ! in_array(strtolower($customer->homeStoreId), array_map(static fn (StoreId $store): string => $store->value, $visible), true)) {
            return [];
        }

        $carts = $this->reads->ofCustomer($customerId, $held === null ? null : array_map(static fn (StoreId $store): string => $store->value, $held));

        if ($carts === []) {
            return [];
        }

        $lines = $this->reads->linesOf(array_map(static fn (array $cart): string => $cart['id'], $carts));
        $records = $this->sizes->of(array_values(array_unique(array_map(static fn (array $line): string => $line['variant_id'], array_merge(...array_values($lines))))));
        $groups = [];

        foreach ($carts as $cart) {
            $mine = $lines[$cart['id']] ?? [];
            $prices = $this->pricer->price(StoreId::fromString($cart['store_id']), $mine);
            $priced = [];

            foreach ($prices->lines ?? [] as $price) {
                $priced[$price->variantId.'|'.$price->mode->value] = $price->total;
            }

            $rows = [];

            foreach ($mine as $line) {
                $record = $records[$line['variant_id']] ?? null;

                // A size Catalog no longer has: nothing to show of it.
                if ($record === null) {
                    continue;
                }

                $rows[] = new CustomerCartLine(
                    $line['variant_id'], $locale === 'ar' ? $record['nameAr'] : $record['nameEn'], $record['code'], $line['sale_mode'], $line['quantity'],
                    $priced[$line['variant_id'].'|'.$line['sale_mode']] ?? null,
                );
            }

            $groups[] = new CustomerCart(
                $cart['store_id'], $rows,
                $prices === null || $prices->lines === [] ? null : $prices->netSubtotal,
                CarbonImmutable::parse($cart['updated_at']), $customer->phone,
            );
        }

        return $groups;
    }
}
