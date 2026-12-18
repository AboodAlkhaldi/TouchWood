<?php

declare(strict_types=1);

use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Modules\Access\Application\Permission\AccessPermissions;
use Modules\Sales\Application\SalesPermissions;
use Shared\Application\ActorContext;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\AdminBrowser;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;
use Tests\Modules\Content\Support\ContentScreen as Screen;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;

use function Pest\Laravel\seed;

/*
| "Place an order" for a customer as pages (changes-2026-12.md §4.3): the button in the Cart section of the customer's
| page by what the reader holds, the page with the cart, the addresses, the blockers, the delivery and the ways to pay,
| Place over HTTP with its ticks and note, and the queries the page reads.
|
| Every helper here is named after this file's subject: a Pest file's functions are global.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['session.driver' => 'database', 'session.lottery' => [0, 100], 'access.storefront.phone_without_code' => false]);
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
    Queue::fake();
});

/**
 * A customer with a cart in 'sa' and an address there, the real ActorContext given back after.
 *
 * @return array{customer: string, address: string}
 */
function placeScreensCustomer(): array
{
    $previous = app()->getBindings()[ActorContext::class]['concrete'] ?? null;

    try {
        $ready = Cx::ready();

        return ['customer' => $ready['customer'], 'address' => $ready['address']];
    } finally {
        app()->scoped(ActorContext::class, $previous);
        app()->forgetScopedInstances();
    }
}

/** @param  list<string>  $permissions */
function placeScreensStaff(array $permissions): AdminBrowser
{
    $staffId = Fx::staffWith($permissions, ['sa']);
    $browser = new AdminBrowser('10.9.6.'.random_int(20, 250));

    $browser->post('/admin/sign-in', [
        'email' => (string) DB::table('access.staff_users')->where('id', $staffId)->value('email'),
        'password' => Fx::STAFF_PASSWORD,
    ])->assertRedirect('/admin/sign-in/code');
    $browser->post('/admin/sign-in/code', ['code' => RecordingSecurityMessages::installed()->lastCode()])->assertRedirect('/admin');

    return $browser;
}

/** @return array<string, mixed> */
function placeScreensProps(AdminBrowser $browser, string $uri, string $component): array
{
    $props = [];

    $browser->get($uri)->assertOk()->assertInertia(function (AssertableInertia $page) use ($component, &$props) {
        $page->component($component);
        $props = $page->toArray()['props'];
    });

    return $props;
}

/** @return list<string> */
function placeScreensJob(): array
{
    return [AccessPermissions::CUSTOMER_VIEW, SalesPermissions::CART_VIEW, SalesPermissions::ORDER_PLACE_FOR_CUSTOMER];
}

it('offers "Place an order" in the Cart section to a holder of the job only', function () {
    ['customer' => $customer] = placeScreensCustomer();
    $with = placeScreensProps(placeScreensStaff(placeScreensJob()), "/admin/customers/{$customer}", 'Access/Admin/Customers/Show');
    $without = placeScreensProps(placeScreensStaff([AccessPermissions::CUSTOMER_VIEW, SalesPermissions::CART_VIEW]), "/admin/customers/{$customer}", 'Access/Admin/Customers/Show');
    $mayPlace = static function (array $props): ?bool {
        foreach ((array) $props['sections'] as $section) {
            if (is_array($section) && $section['key'] === 'carts') {
                return $section['data']['stores'][0]['mayPlace'];
            }
        }

        return null;
    };

    expect($mayPlace($with))->toBeTrue()->and($mayPlace($without))->toBeFalse();
});

it('shows the cart as it is, the addresses, the blockers with their ticks, the delivery and the ways to pay', function () {
    ['customer' => $customer, 'address' => $address] = placeScreensCustomer();
    DB::table('access.customers')->where('id', $customer)->update(['email_verified_at' => null]);
    $props = placeScreensProps(placeScreensStaff(placeScreensJob()), "/admin/customers/{$customer}/place-order?store=sa", 'Sales/Admin/Carts/PlaceOrder');

    expect([$props['customerId'], $props['addressId'], $props['refusal']])->toBe([$customer, $address, null])
        ->and($props['quoteId'])->toBeString()
        ->and(array_map(static fn (array $line): int => $line['quantity'], $props['cart']['lines']))->toBe([2, 1])
        ->and($props['blockers'])->toBe([['code' => 'EMAIL_NOT_VERIFIED', 'passable' => true]])
        ->and($props['ways'])->toBe(['STAFF_CONTACT'])
        ->and($props['carriers'])->toHaveCount(1)
        ->and($props['total']['minor'])->toBeGreaterThan(0)
        ->and($props['terms']['policyId'])->toBe(Cx::terms());
});

it('shows a blocker staff may not pass as a refusal, with no quote to place', function () {
    ['customer' => $customer] = placeScreensCustomer();
    DB::table('access.customers')->where('id', $customer)->update(['phone_verified_at' => null]);
    $props = placeScreensProps(placeScreensStaff(placeScreensJob()), "/admin/customers/{$customer}/place-order?store=sa", 'Sales/Admin/Carts/PlaceOrder');

    expect($props['blockers'])->toBe([['code' => 'PHONE_NOT_ACCEPTED', 'passable' => false]])
        ->and($props['quoteId'])->toBeNull()
        ->and($props['refusal'])->toBeString();
});

it('refuses the page to a reader without the job', function () {
    ['customer' => $customer] = placeScreensCustomer();

    placeScreensStaff([AccessPermissions::CUSTOMER_VIEW, SalesPermissions::CART_VIEW])->get("/admin/customers/{$customer}/place-order?store=sa")->assertForbidden();
});

it('places the order with the ticks and the note, and opens its page; without the tick it says why', function () {
    ['customer' => $customer] = placeScreensCustomer();
    DB::table('access.customers')->where('id', $customer)->update(['email_verified_at' => null]);
    $browser = placeScreensStaff([...placeScreensJob(), SalesPermissions::ORDER_VIEW]);
    $props = placeScreensProps($browser, "/admin/customers/{$customer}/place-order?store=sa", 'Sales/Admin/Carts/PlaceOrder');
    $send = static fn (array $ticks) => $browser->post("/admin/customers/{$customer}/place-order", [
        'store' => $props['storeId'], 'quote' => $props['quoteId'], 'note' => 'Asked by phone.', 'terms_by_phone' => true,
        'terms_id' => $props['terms']['policyId'], 'terms_version' => $props['terms']['version'], ...$ticks,
    ]);

    expect(Screen::errors($send([]))['form'] ?? null)->toBe(__('sales::errors.blocker_not_passed.detail'))
        ->and(DB::table('sales.orders')->count())->toBe(0);

    $order = DB::table('sales.orders')->where('customer_id', $customer);
    $response = $send(['pass_email' => true]);
    $id = (string) $order->value('id');

    $response->assertRedirect("/admin/orders/{$id}");

    expect([$order->value('placed_note'), $order->value('way_to_pay')])->toBe(['Asked by phone.', 'STAFF_CONTACT']);

    $page = placeScreensProps($browser, "/admin/orders/{$id}", 'Sales/Admin/Orders/Show');

    expect($page['placedBy']['note'])->toBe('Asked by phone.')
        ->and($page['placedBy']['name'])->toBeString();
});

it('goes back to the customer\'s page after placing for a reader who may not open the order', function () {
    ['customer' => $customer] = placeScreensCustomer();
    $browser = placeScreensStaff(placeScreensJob());
    $props = placeScreensProps($browser, "/admin/customers/{$customer}/place-order?store=sa", 'Sales/Admin/Carts/PlaceOrder');

    $browser->post("/admin/customers/{$customer}/place-order", [
        'store' => $props['storeId'], 'quote' => $props['quoteId'], 'note' => 'Asked by phone.', 'terms_by_phone' => true,
        'terms_id' => $props['terms']['policyId'], 'terms_version' => $props['terms']['version'],
    ])->assertRedirect("/admin/customers/{$customer}");

    expect(DB::table('sales.orders')->where('customer_id', $customer)->value('placed_note'))->toBe('Asked by phone.');
});

it('refuses a Place sent to another customer\'s address than the quote\'s', function () {
    ['customer' => $customer] = placeScreensCustomer();
    $other = Cx::customer();
    $browser = placeScreensStaff(placeScreensJob());
    $props = placeScreensProps($browser, "/admin/customers/{$customer}/place-order?store=sa", 'Sales/Admin/Carts/PlaceOrder');

    $response = $browser->post("/admin/customers/{$other}/place-order", [
        'store' => $props['storeId'], 'quote' => $props['quoteId'], 'note' => 'Asked by phone.', 'terms_by_phone' => true,
        'terms_id' => $props['terms']['policyId'], 'terms_version' => $props['terms']['version'],
    ]);

    expect(Screen::errors($response)['form'] ?? null)->toBe(__('sales::errors.quote_not_found.detail'))
        ->and(DB::table('sales.orders')->count())->toBe(0);
});

it('reads the page in a bounded number of queries', function () {
    ['customer' => $customer] = placeScreensCustomer();
    $browser = placeScreensStaff(placeScreensJob());
    $uri = "/admin/customers/{$customer}/place-order?store=sa";
    $browser->get($uri)->assertOk();
    $count = 0;
    DB::listen(function (QueryExecuted $query) use (&$count): void {
        $count++;
    });
    $browser->get($uri)->assertOk();

    // Measured 2026-12-17 on a second visit, every query of the request with the panel's frame: 52 - the Cart section's read
    // (the customer, the carts, their lines, the sizes, Pricing), the addresses, the blockers (the customer, the orders
    // waiting), and the quote as checkout builds it (the customer again for who may order and the contact, the cart, Catalog,
    // Inventory, Pricing, the gift, Shipping, Payments) and its row. The customer is read five times, each with the SMS
    // countries (Access's mapper): one read per use case that authorizes on its own. A target to reduce toward, not a cap.
    expect($count)->toBeLessThanOrEqual(52);
});
