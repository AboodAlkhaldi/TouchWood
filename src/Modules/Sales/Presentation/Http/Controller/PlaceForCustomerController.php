<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Controller;

use App\Http\FormErrors;
use App\Http\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Modules\Sales\Application\Command\PlaceOrder\ForCustomer;
use Modules\Sales\Application\Command\PlaceOrder\PlaceOrder;
use Modules\Sales\Application\Command\PlaceOrder\PlaceOrderHandler;
use Modules\Sales\Application\Command\StartCheckout\StartCheckoutHandler;
use Modules\Sales\Application\Query\SalesActions\SalesActionsForReader;
use Modules\Sales\Application\Query\ViewCustomerCarts\ViewCustomerCartsHandler;
use Modules\Sales\Presentation\Http\Resource\PlaceForCustomerPages;
use Shared\Domain\Error\DomainError;
use Shared\Domain\ValueObject\StoreId;

/*
| Staff place an order for a customer (changes-2026-12.md §4.3, owner 2026-12-17): the page, from the staff customer
| page's Cart section, and its Place. Who may do either is Sales's answer, never the routing's: `StartCheckout` and
| `PlaceOrder` ask for `sales.order.place_for_customer` in the store.
*/
final readonly class PlaceForCustomerController
{
    /** @var list<string> */
    private const array WORDS = ['sales::admin_place_order', 'sales::admin_carts', 'sales::errors', 'admin'];

    public function __construct(
        private Page $page,
        private PlaceForCustomerPages $pages,
        private SalesActionsForReader $actions,
    ) {}

    public function show(Request $request, string $customer, StartCheckoutHandler $start, ViewCustomerCartsHandler $carts): Response
    {
        return $this->page->render('Sales/Admin/Carts/PlaceOrder', $this->pages->page(
            $customer, self::query($request, 'store'), self::query($request, 'address'), self::query($request, 'carrier'), self::query($request, 'way'), $start, $carts,
        )->toArray(), self::WORDS);
    }

    public function place(Request $request, string $customer, PlaceOrderHandler $handler): RedirectResponse
    {
        try {
            $placed = $handler->handle(new PlaceOrder(
                self::text($request, 'store'),
                self::text($request, 'quote'),
                $request->boolean('terms_by_phone'),
                ShopCheckoutController::shown($request),
                new ForCustomer(self::text($request, 'note'), $request->boolean('pass_email'), $request->boolean('pass_waiting'), $customer),
            ));
        } catch (DomainError $error) {
            return FormErrors::back($request, $error, ['note', 'pass_email', 'pass_waiting', 'terms_by_phone']);
        }

        $done = __('sales::admin_place_order.placed', ['number' => $placed->number]);

        // The order's page for a reader who may open it there; else back to the customer's page. Placed, the store is a store.
        return $this->actions->forStore(StoreId::fromString(self::text($request, 'store')))->mayViewOrders
            ? redirect()->route('sales.admin.orders.show', ['order' => $placed->id])->with('status', $done)
            : redirect()->route('access.staff.customers.show', ['customer' => $customer])->with('status', $done);
    }

    private static function query(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function text(Request $request, string $key): string
    {
        $value = $request->input($key);

        return is_string($value) ? $value : '';
    }
}
