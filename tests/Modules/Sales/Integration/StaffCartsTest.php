<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Access\Application\Permission\AccessPermissions;
use Modules\Ops\Application\OpsPermissions;
use Modules\Sales\Application\Query\ListCarts\ListCarts;
use Modules\Sales\Application\Query\ListCarts\ListCartsHandler;
use Modules\Sales\Application\Query\Staff\CartMessageReach;
use Modules\Sales\Application\Query\ViewCustomerCarts\ViewCustomerCarts;
use Modules\Sales\Application\Query\ViewCustomerCarts\ViewCustomerCartsHandler;
use Modules\Sales\Application\SalesPermissions;
use Shared\Application\Unauthorized;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Pricing\Support\PricingFixtures as Rx;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;

use function Pest\Laravel\seed;

/*
| Staff see customers' carts (changes-2026-12.md §4.2, owner 2026-12-17): the store's signed-in customers' carts
| that hold a line, the last change first, 25 a page, at today's prices - never a guest's, an empty one or an
| anonymized customer's - for `sales.cart.view` in that store only; and one customer's carts for their page.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
});

/** A cart of a customer in a store with one line of the size, last changed `$minutesAgo` minutes ago. */
function scCart(string $customer, string $variant, int $minutesAgo = 0, string $storeCode = 'sa', int $quantity = 1): string
{
    $id = strtolower((string) Str::ulid());
    $at = CarbonImmutable::now()->subMinutes($minutesAgo);
    DB::table('sales.carts')->insert(['id' => $id, 'store_id' => Fx::storeId($storeCode), 'customer_id' => $customer, 'created_at' => $at, 'updated_at' => $at]);
    DB::table('sales.cart_lines')->insert(['cart_id' => $id, 'variant_id' => $variant, 'sale_mode' => 'RETAIL', 'quantity' => $quantity, 'added_at' => $at]);

    return $id;
}

/**
 * @param  list<string>  $permissions
 * @param  list<string>  $stores
 */
function scStaff(array $permissions, array $stores = ['sa']): string
{
    $staff = Fx::staffWith($permissions, $stores);
    Fx::actAsStaff($staff);

    return $staff;
}

/** @return list<string> the customers of the store's carts, as listed */
function scListed(?string $after = null, string $storeCode = 'sa'): array
{
    return array_map(static fn ($row): string => $row->customerId, app(ListCartsHandler::class)->handle(new ListCarts(Fx::storeId($storeCode), $after))->carts);
}

it('lists the store\'s carts newest change first, each with its customer, its lines and its value at today\'s prices', function () {
    ['customer' => $first, 'variants' => $variants] = Cx::ready();
    $second = Cx::customer();
    scCart($second, $variants[1], quantity: 3);
    DB::table('sales.carts')->where('customer_id', $first)->update(['updated_at' => CarbonImmutable::now()->subHour()]);
    scStaff([SalesPermissions::CART_VIEW, AccessPermissions::CUSTOMER_VIEW]);

    $page = app(ListCartsHandler::class)->handle(new ListCarts(Fx::storeId('sa')));
    [$new, $old] = $page->carts;

    // Two of the 100.00 size and one of the 50.00 = 250.00; three of the 50.00 = 150.00.
    expect(array_map(static fn ($row): string => $row->customerId, $page->carts))->toBe([$second, $first])
        ->and([$old->lines, $old->pieces, $old->value?->minorUnits, $old->accountType->value, $old->mayOpen])->toBe([2, 3, 250_00, 'INDIVIDUAL', true])
        ->and([$new->lines, $new->pieces, $new->value?->minorUnits])->toBe([1, 3, 150_00])
        ->and($old->customerName)->toBe('Sara Ali')
        ->and($old->phone)->toBe(DB::table('access.customers')->where('id', $first)->value('phone'))
        ->and($page->next)->toBeNull();

    // A price changed since is the price shown: the value is read now, never kept.
    Rx::set('sa', [$variants[0] => '10.00', $variants[1] => '50.00']);

    expect(app(ListCartsHandler::class)->handle(new ListCarts(Fx::storeId('sa')))->carts[1]->value?->minorUnits)->toBe(70_00);
});

it('never lists a guest\'s cart, an empty cart or an anonymized customer\'s cart', function () {
    ['customer' => $kept, 'variants' => $variants] = Cx::ready();
    $emptied = Cx::customer();
    $empty = scCart($emptied, $variants[0]);
    DB::table('sales.cart_lines')->where('cart_id', $empty)->delete();
    $gone = Cx::customer();
    scCart($gone, $variants[0]);
    DB::table('access.customers')->where('id', $gone)->update(['anonymized_at' => CarbonImmutable::now()]);
    // A guest's cart in the same store.
    $guest = strtolower((string) Str::ulid());
    DB::table('sales.carts')->insert(['id' => $guest, 'store_id' => Fx::storeId('sa'), 'guest_id' => strtolower((string) Str::ulid()), 'created_at' => now(), 'updated_at' => now()]);
    DB::table('sales.cart_lines')->insert(['cart_id' => $guest, 'variant_id' => $variants[0], 'sale_mode' => 'RETAIL', 'quantity' => 1, 'added_at' => now()]);
    scStaff([SalesPermissions::CART_VIEW]);

    expect(scListed())->toBe([$kept]);
});

it('reaches only the stores where the reader holds the permission, and nothing without it', function () {
    ['customer' => $inSa, 'variants' => $variants] = Cx::ready();
    $other = Cx::customer();
    scCart($other, $variants[0], storeCode: 'eg');

    scStaff([SalesPermissions::CART_VIEW], ['sa']);
    expect(scListed())->toBe([$inSa])
        ->and(fn () => scListed(storeCode: 'eg'))->toThrow(Unauthorized::class);

    scStaff([SalesPermissions::CART_VIEW], ['eg']);
    expect(scListed(storeCode: 'eg'))->toBe([$other])
        ->and(fn () => scListed())->toThrow(Unauthorized::class);

    // Another job of Sales is no reach into carts.
    scStaff([SalesPermissions::ORDER_VIEW]);
    expect(fn () => scListed())->toThrow(Unauthorized::class);
});

it('pages 25 at a time, the last change first, and a customer\'s personal details only for a reader who may view them', function () {
    ['variants' => $variants] = Cx::ready();
    $ids = [];

    foreach (range(1, 26) as $n) {
        $ids[] = Cx::customer();
        scCart($ids[$n - 1], $variants[0], $n + 10);
    }

    scStaff([SalesPermissions::CART_VIEW]);
    $first = app(ListCartsHandler::class)->handle(new ListCarts(Fx::storeId('sa')));
    $second = app(ListCartsHandler::class)->handle(new ListCarts(Fx::storeId('sa'), $first->next));

    // 27 carts (the ready customer's too): 25, then the last two; the oldest of all is last.
    expect(count($first->carts))->toBe(25)
        ->and($first->next)->not->toBeNull()
        ->and(count($second->carts))->toBe(2)
        ->and($second->next)->toBeNull()
        ->and($second->carts[1]->customerId)->toBe($ids[25])
        ->and(array_intersect(array_map(static fn ($row): string => $row->cartId, $first->carts), array_map(static fn ($row): string => $row->cartId, $second->carts)))->toBe([])
        // No customer-view job: the name is shown, the phone and the page are not.
        ->and([$first->carts[0]->phone, $first->carts[0]->mayOpen])->toBe([null, false])
        ->and(scListed('not-a-cart'))->toBe([]);
});

it('starts the next page where the last one ended, even when that cart changed or was emptied since', function () {
    ['variants' => $variants] = Cx::ready();
    $ids = [];

    foreach (range(1, 26) as $n) {
        $ids[] = Cx::customer();
        scCart($ids[$n - 1], $variants[0], $n + 10);
    }

    scStaff([SalesPermissions::CART_VIEW]);
    $first = app(ListCartsHandler::class)->handle(new ListCarts(Fx::storeId('sa')));
    $lastCart = $first->carts[24]->cartId;

    // The shopper touches the page's last cart: its change is now the newest, and the next page still follows.
    DB::table('sales.carts')->where('id', $lastCart)->update(['updated_at' => now()]);
    $moved = app(ListCartsHandler::class)->handle(new ListCarts(Fx::storeId('sa'), $first->next));
    // The same cart emptied (its last line taken away): the next page still follows.
    DB::table('sales.cart_lines')->where('cart_id', $lastCart)->delete();
    $emptied = app(ListCartsHandler::class)->handle(new ListCarts(Fx::storeId('sa'), $first->next));
    $later = static fn ($page): array => array_map(static fn ($row): string => $row->cartId, $page->carts);

    expect(count($moved->carts))->toBe(2)
        ->and($later($moved))->toBe($later($emptied))
        ->and(array_intersect(array_map(static fn ($row): string => $row->cartId, $first->carts), $later($moved)))->toBe([]);
});

it('ties the Message offer to Ops\'s own name for the job', function () {
    expect(CartMessageReach::MESSAGE_ONE)->toBe(OpsPermissions::MESSAGE_SEND_ONE);
});

it('shows a customer\'s carts only from the stores the reader holds the permission in, with every line at today\'s price', function () {
    ['customer' => $customer, 'variants' => $variants] = Cx::ready();
    // The same customer's cart in another store, where none of it is on sale: no price, so no value.
    scCart($customer, $variants[0], storeCode: 'eg', quantity: 4);
    $view = static fn (): array => app(ViewCustomerCartsHandler::class)->handle(new ViewCustomerCarts($customer, 'en'));

    scStaff([SalesPermissions::CART_VIEW, AccessPermissions::CUSTOMER_VIEW], ['sa']);
    [$cart] = $view();

    expect(count($view()))->toBe(1)
        ->and($cart->storeId)->toBe(Fx::storeId('sa'))
        ->and($cart->value?->minorUnits)->toBe(250_00)
        ->and(array_map(static fn ($line): array => [$line->variantId, $line->mode, $line->quantity, $line->total?->minorUnits], $cart->lines))->toBe([[$variants[0], 'RETAIL', 2, 200_00], [$variants[1], 'RETAIL', 1, 50_00]])
        ->and($cart->lines[0]->code)->not->toBe('')
        ->and($cart->lines[0]->name)->not->toBe('');

    scStaff([SalesPermissions::CART_VIEW, AccessPermissions::CUSTOMER_VIEW], ['sa', 'eg']);
    $both = $view();
    $eg = array_values(array_filter($both, static fn ($cart): bool => $cart->storeId === Fx::storeId('eg')))[0];

    expect(count($both))->toBe(2)
        ->and([$eg->value, $eg->lines[0]->total, $eg->lines[0]->quantity])->toBe([null, null, 4]);

    // No store with the job: no section. A customer the reader may not see, or no such customer: no carts.
    scStaff([AccessPermissions::CUSTOMER_VIEW]);
    expect($view(...))->toThrow(Unauthorized::class);
    scStaff([SalesPermissions::CART_VIEW]);
    expect($view())->toBe([])
        ->and(app(ViewCustomerCartsHandler::class)->handle(new ViewCustomerCarts('nobody', 'en')))->toBe([]);
});
