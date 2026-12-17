<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\Access\Application\Permission\AccessPermissions;
use Modules\Sales\Application\SalesPermissions;
use Shared\Application\ActorContext;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\AdminBrowser;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;

use function Pest\Laravel\seed;

/*
| Customers' carts as pages (changes-2026-12.md §4.2): the panel's Carts, the Cart section of the staff customer's
| page, the menu entry and the Message link - each by what the reader holds, none changing a cart - with the
| queries the page and the section read.
|
| Every helper here is named after this file's subject: a Pest file's functions are global.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['session.driver' => 'database', 'session.lottery' => [0, 100]]);
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
    Queue::fake();
});

/**
 * A customer with a cart (two of a 100.00 size, one of a 50.00) in 'sa', the real ActorContext given back after.
 *
 * @return array{customer: string, variants: list<string>}
 */
function cartScreensCustomer(): array
{
    $previous = app()->getBindings()[ActorContext::class]['concrete'] ?? null;

    try {
        $ready = Cx::ready();

        return ['customer' => $ready['customer'], 'variants' => $ready['variants']];
    } finally {
        app()->scoped(ActorContext::class, $previous);
        app()->forgetScopedInstances();
    }
}

/**
 * @param  list<string>  $permissions
 * @param  list<string>  $stores
 */
function cartScreensStaff(array $permissions, array $stores = ['sa']): AdminBrowser
{
    $staffId = Fx::staffWith($permissions, $stores);
    $browser = new AdminBrowser('10.9.5.'.random_int(20, 250));

    $browser->post('/admin/sign-in', [
        'email' => (string) DB::table('access.staff_users')->where('id', $staffId)->value('email'),
        'password' => Fx::STAFF_PASSWORD,
    ])->assertRedirect('/admin/sign-in/code');
    $browser->post('/admin/sign-in/code', ['code' => RecordingSecurityMessages::installed()->lastCode()])->assertRedirect('/admin');

    return $browser;
}

/** @return array<string, mixed> */
function cartScreensProps(AdminBrowser $browser, string $uri, string $component): array
{
    $props = [];

    $browser->get($uri)->assertOk()->assertInertia(function (AssertableInertia $page) use ($component, &$props) {
        $page->component($component);
        $props = $page->toArray()['props'];
    });

    return $props;
}

/** The queries one visit runs, all of them. */
function cartScreensQueries(AdminBrowser $browser, string $uri): int
{
    $browser->get($uri)->assertOk();
    $count = 0;
    DB::listen(function (QueryExecuted $query) use (&$count): void {
        $count++;
    });
    $browser->get($uri)->assertOk();

    return $count;
}

/**
 * The sections the customer's page was sent, by key.
 *
 * @param  array<string, mixed>  $props
 * @return array<string, mixed>|null
 */
function cartScreensSection(array $props, string $key): ?array
{
    foreach ((array) $props['sections'] as $section) {
        if (is_array($section) && $section['key'] === $key) {
            return $section;
        }
    }

    return null;
}

/**
 * The menu's Carts entry, or null when this person was offered none.
 *
 * @return array<string, mixed>|null
 */
function cartScreensMenuEntry(AdminBrowser $browser): ?array
{
    $found = null;

    $browser->get('/admin')->assertOk()->assertInertia(function (AssertableInertia $inertia) use (&$found) {
        foreach ((array) $inertia->toArray()['props']['menu'] as $group) {
            foreach ((array) ($group['entries'] ?? []) as $entry) {
                if (is_array($entry) && ($entry['key'] ?? null) === 'carts') {
                    $found = [...$entry, 'group' => $group['key'] ?? null];
                }
            }
        }
    });

    return $found;
}

describe('The Carts page', function () {
    it('lists the store\'s carts with the customer, the lines and the value, and refuses a reader without the job', function () {
        ['customer' => $customer] = cartScreensCustomer();
        $props = cartScreensProps(cartScreensStaff([SalesPermissions::CART_VIEW, AccessPermissions::CUSTOMER_VIEW]), '/admin/carts', 'Sales/Admin/Carts/Index');
        [$row] = $props['carts'];

        expect([$row['customerId'], $row['customerName'], $row['accountType'], $row['lines'], $row['pieces'], $row['mayOpen']])->toBe([$customer, 'Sara Ali', 'INDIVIDUAL', 2, 3, true])
            ->and($row['value']['minor'])->toBe(250_00)
            // The panel's own way of writing money: the store's decimals and Latin digits.
            ->and($row['value']['text'])->toContain('250.00')
            ->and($row['phone'])->toBe(DB::table('access.customers')->where('id', $customer)->value('phone'))
            ->and([$props['storeCode'], $props['next'], $props['mayMessage']])->toBe(['sa', null, false]);

        cartScreensStaff([SalesPermissions::ORDER_VIEW])->get('/admin/carts')->assertForbidden();
        cartScreensStaff([SalesPermissions::CART_VIEW], ['sa'])->get('/admin/carts?store=eg')->assertForbidden();
    });

    it('offers Message only to a holder of ops.message.send_one, and leaves the phone out for a reader who may not view the customer', function () {
        cartScreensCustomer();

        $writer = cartScreensProps(cartScreensStaff([SalesPermissions::CART_VIEW, AccessPermissions::CUSTOMER_VIEW, 'ops.message.send_one']), '/admin/carts', 'Sales/Admin/Carts/Index');
        $viewer = cartScreensProps(cartScreensStaff([SalesPermissions::CART_VIEW]), '/admin/carts', 'Sales/Admin/Carts/Index');

        expect($writer['mayMessage'])->toBeTrue()
            ->and($viewer['mayMessage'])->toBeFalse()
            ->and([$viewer['carts'][0]['phone'], $viewer['carts'][0]['mayOpen']])->toBe([null, false]);
    });

    it('shows its menu entry in Customers to the holders of sales.cart.view only', function () {
        $entry = cartScreensMenuEntry(cartScreensStaff([SalesPermissions::CART_VIEW]));

        expect([$entry['group'] ?? null, $entry['href'] ?? null])->toBe(['customers', '/admin/carts'])
            ->and(cartScreensMenuEntry(cartScreensStaff([SalesPermissions::ORDER_VIEW])))->toBeNull();
    });

    it('asks the same few queries of its own for one cart as for several', function () {
        ['variants' => $variants] = cartScreensCustomer();
        // Customers made before the staff member signs in: making one acts as that customer.
        $others = [];

        foreach (range(1, 5) as $n) {
            $others[$n] = Cx::customer();
        }

        $browser = cartScreensStaff([SalesPermissions::CART_VIEW, AccessPermissions::CUSTOMER_VIEW]);
        $one = cartScreensQueries($browser, '/admin/carts');

        foreach ($others as $n => $customer) {
            $id = strtolower((string) Str::ulid());
            $at = CarbonImmutable::now()->subMinutes($n);
            DB::table('sales.carts')->insert(['id' => $id, 'store_id' => Fx::storeId('sa'), 'customer_id' => $customer, 'created_at' => $at, 'updated_at' => $at]);
            DB::table('sales.cart_lines')->insert(['cart_id' => $id, 'variant_id' => $variants[0], 'sale_mode' => 'RETAIL', 'quantity' => 1, 'added_at' => $at]);
        }

        $six = cartScreensQueries($browser, '/admin/carts');

        // Measured 2026-12-17 on a second visit (every query of the request, the panel's frame included): 15 with one
        // cart, 20 with six - one more a cart, since Pricing prices a cart a time (a quantity may change a price).
        // A target to reduce toward, not a cap: a small overage is accepted when recorded here.
        expect($one)->toBeLessThanOrEqual(15)
            ->and($six)->toBeLessThanOrEqual(20);
    });
});

describe('The Cart section on the staff customer page', function () {
    it('shows the lines of the reader\'s stores with the values, and no section to a reader without the job', function () {
        ['customer' => $customer, 'variants' => $variants] = cartScreensCustomer();
        $with = cartScreensProps(cartScreensStaff([AccessPermissions::CUSTOMER_VIEW, SalesPermissions::CART_VIEW, 'ops.message.send_one']), "/admin/customers/{$customer}", 'Access/Admin/Customers/Show');
        $without = cartScreensProps(cartScreensStaff([AccessPermissions::CUSTOMER_VIEW]), "/admin/customers/{$customer}", 'Access/Admin/Customers/Show');
        $section = cartScreensSection($with, 'carts') ?? [];
        [$store] = $section['data']['stores'];

        expect($section['data']['customerId'])->toBe($customer)
            ->and([$store['storeCode'], $store['mayMessage'], $store['value']['minor']])->toBe(['sa', true, 250_00])
            ->and(array_map(static fn (array $line): array => [$line['variantId'], $line['mode'], $line['quantity'], $line['total']['minor']], $store['lines']))->toBe([[$variants[0], 'RETAIL', 2, 200_00], [$variants[1], 'RETAIL', 1, 50_00]])
            ->and($store['phone'])->toBe(DB::table('access.customers')->where('id', $customer)->value('phone'))
            ->and(cartScreensSection($without, 'carts'))->toBeNull();
    });

    it('reads the section in 8 queries more than the page without it', function () {
        ['customer' => $customer] = cartScreensCustomer();
        $with = cartScreensQueries(cartScreensStaff([AccessPermissions::CUSTOMER_VIEW, SalesPermissions::CART_VIEW]), "/admin/customers/{$customer}");
        $without = cartScreensQueries(cartScreensStaff([AccessPermissions::CUSTOMER_VIEW]), "/admin/customers/{$customer}");

        // Measured 2026-12-17: 23 with the section, 15 without - 8 more (the customer, the carts and their lines, the
        // names, Pricing, the store).
        expect($with - $without)->toBeLessThanOrEqual(8);
    });
});
