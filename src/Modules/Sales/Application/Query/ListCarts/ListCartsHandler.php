<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\ListCarts;

use Carbon\CarbonImmutable;
use Modules\Access\Public\Contracts\AccessApi;
use Modules\Access\Public\Dto\CustomerDto;
use Modules\Sales\Application\Query\Staff\CartPlace;
use Modules\Sales\Application\Query\Staff\CartPricer;
use Modules\Sales\Application\Query\Staff\CartReads;
use Modules\Sales\Application\Query\Staff\StaffCartRow;
use Modules\Sales\Application\Query\Staff\StaffCartsPage;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\InvalidSalesAttribute;
use Shared\Application\Authorizer;
use Shared\Application\PermissionScope;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * **Staff's list of customers' carts** (changes-2026-12.md §4.2, owner 2026-12-17; sales.md §3 ListCarts):
 * `sales.cart.view` in the store — the signed-in customers' carts there that hold at least one line, the last change
 * first, 25 a page. Never a guest's cart, never an anonymized customer's. Each with its customer, its lines and
 * pieces and **what it comes to at today's prices** (Pricing). A reader may see a customer's name; the phone
 * and the customer's page only when the reader may view that customer at all (access.md amendment 72(e)).
 * Read only.
 */
final readonly class ListCartsHandler
{
    public const string PERMISSION = SalesPermissions::CART_VIEW;

    /** Carts a page. */
    public const int PAGE = 25;

    public function __construct(
        private Authorizer $authorizer,
        private CartReads $reads,
        private CartPricer $pricer,
        private AccessApi $access,
    ) {}

    /**
     * @throws Unauthorized|InvalidSalesAttribute
     */
    public function handle(ListCarts $query): StaffCartsPage
    {
        $id = strtolower(trim($query->storeId));
        $store = Ulids::valid($id) ? StoreId::fromString($id) : throw new InvalidSalesAttribute('store', 'a store');
        $this->authorizer->authorize(self::PERMISSION, PermissionScope::store($store));
        $after = $query->after === null ? null : CartPlace::fromWord($query->after);

        if ($query->after !== null && $after === null) {
            return new StaffCartsPage([], null);
        }

        $found = $this->reads->ofStore($store->value, $after, self::PAGE + 1);
        $page = array_slice($found, 0, self::PAGE);
        $customers = $page === [] ? [] : $this->access->customers(array_values(array_unique(array_map(static fn (array $row): string => $row['customer_id'], $page))));
        $viewable = $this->access->customerViewStores();
        $viewable = $viewable === null ? null : array_map(static fn (StoreId $held): string => $held->value, $viewable);
        $lines = $this->reads->linesOf(array_map(static fn (array $row): string => $row['id'], $page));
        $rows = [];

        foreach ($page as $row) {
            $customer = $customers[$row['customer_id']] ?? null;

            // A customer who is gone, or emptied of everything personal, has no cart to show.
            if (! $customer instanceof CustomerDto || $customer->anonymized) {
                continue;
            }

            $mayView = $viewable === null || in_array(strtolower($customer->homeStoreId), $viewable, true);
            $prices = $this->pricer->price($store, $lines[$row['id']] ?? []);

            $rows[] = new StaffCartRow(
                $row['id'], $customer->id, trim($customer->firstName.' '.$customer->lastName), $customer->accountType,
                $mayView ? $customer->phone : null, $mayView, $row['line_count'], $row['pieces'],
                $prices === null || $prices->lines === [] ? null : $prices->netSubtotal,
                CarbonImmutable::parse($row['updated_at']),
            );
        }

        $last = $page === [] ? null : $page[count($page) - 1];

        return new StaffCartsPage($rows, count($found) > self::PAGE && $last !== null ? CartPlace::of($last['updated_at'], $last['id'])->word() : null);
    }
}
