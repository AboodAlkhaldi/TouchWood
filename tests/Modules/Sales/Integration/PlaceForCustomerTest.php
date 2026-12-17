<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Modules\Access\Application\Permission\AccessPermissions;
use Modules\Access\Public\Contracts\AccessApi;
use Modules\Access\Public\Events\CustomerAnonymized;
use Modules\Payments\Application\Command\ChangeKeys\ChangeKeys;
use Modules\Payments\Application\Command\ChangeKeys\ChangeKeysHandler;
use Modules\Payments\Application\Command\SwitchGateway\SwitchGateway;
use Modules\Payments\Application\Command\SwitchGateway\SwitchGatewayHandler;
use Modules\Payments\Application\Gateway\KeyTester;
use Modules\Payments\Domain\Exception\NoOnlinePayment;
use Modules\Payments\Public\Contracts\PaymentsApi;
use Modules\Payments\Public\Events\PaymentRequested;
use Modules\Platform\Application\Command\DeactivateStore\DeactivateStore;
use Modules\Platform\Application\Command\DeactivateStore\DeactivateStoreHandler;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSetting;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSettingHandler;
use Modules\Sales\Application\Command\PlaceOrder\ForCustomer;
use Modules\Sales\Application\Command\PlaceOrder\PlaceOrder;
use Modules\Sales\Application\Command\PlaceOrder\PlaceOrderHandler;
use Modules\Sales\Application\Command\StartCheckout\StartCheckout;
use Modules\Sales\Application\Command\StartCheckout\StartCheckoutHandler;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfViews;
use Modules\Sales\Application\Query\ViewOrder\ViewOrder;
use Modules\Sales\Application\Query\ViewOrder\ViewOrderHandler;
use Modules\Sales\Application\Quote\OrderBlocker;
use Modules\Sales\Application\Quote\QuoteRules;
use Modules\Sales\Application\Quote\QuoteView;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Application\SalesSettings;
use Modules\Sales\Domain\Exception\BlockerNotPassed;
use Modules\Sales\Domain\Exception\InvalidSalesAttribute;
use Modules\Sales\Domain\Exception\MayNotOrder;
use Modules\Sales\Domain\Exception\NotOrderable;
use Modules\Sales\Domain\Exception\QuoteChanged;
use Modules\Sales\Domain\Exception\QuoteNotFound;
use Modules\Sales\Domain\Exception\TermsNotAccepted;
use Modules\Sales\Domain\Model\PlacedByStaff;
use Modules\Sales\Domain\Model\PlacedOrder;
use Modules\Sales\Infrastructure\Listener\ForgetCustomer;
use Modules\Sales\Public\Contracts\SalesReports;
use Modules\Sales\Public\Events\OrderPlaced;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\B2B\Support\B2BFixtures as Bx;
use Tests\Modules\Inventory\Support\InventoryFixtures as Ix;
use Tests\Modules\Payments\Support\FakeMyFatoorah;
use Tests\Modules\Promotions\Support\PromotionsFixtures as Pr;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;
use Tests\Modules\Sales\Support\DealershipFixtures as Dx;

use function Pest\Laravel\seed;

/*
| Staff place an order for a customer (changes-2026-12.md §4.3, owner 2026-12-17; picks P17, P18, P27, P28; Q35): from the
| customer's cart, on one of their saved addresses, by holders of `sales.order.place_for_customer` in the store, under the
| customer's own rules but for the blockers staff may pass - each by its own tick - and with no coupon and no points. The
| order keeps who placed it and their note; the audit log both; Online sends the 60-minute pay-online link at once.
|
| Every helper here is named after this file's subject: a Pest file's functions are global.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    config(['access.storefront.phone_without_code' => false]);
});

/**
 * A customer with a cart (two of a 100.00 size, one of a 50.00) and an address in 'sa', and a staff member holding the job
 * there (and seeing customers) acting.
 *
 * @param  list<string>  $stores
 * @param  list<string>|null  $permissions
 * @return array{customer: string, address: string, variants: list<string>, product: string, staff: string}
 */
function pfcReady(string $accountType = 'individual', array $stores = ['sa'], ?array $permissions = null): array
{
    $ready = Cx::ready($accountType);
    $staff = Fx::staffWith($permissions ?? [SalesPermissions::ORDER_PLACE_FOR_CUSTOMER, AccessPermissions::CUSTOMER_VIEW], $stores);
    Fx::actAsStaff($staff);

    return [...$ready, 'staff' => $staff];
}

function pfcQuote(string $customer, string $address, ?string $way = null, string $storeCode = 'sa'): QuoteView
{
    return app(StartCheckoutHandler::class)->handle(new StartCheckout(Fx::storeId($storeCode), $address, false, null, $way, null, $customer));
}

function pfcPlace(string $quoteId, string $note = 'Called us, asked us to order for her.', bool $terms = true, bool $email = false, bool $waiting = false, string $storeCode = 'sa'): PlacedOrder
{
    return app(PlaceOrderHandler::class)->handle(new PlaceOrder(Fx::storeId($storeCode), $quoteId, $terms, Cx::shown($storeCode), new ForCustomer($note, $email, $waiting)));
}

/** @return array<string, mixed> */
function pfcOrder(string $orderId): array
{
    return (array) DB::table('sales.orders')->where('id', $orderId)->first();
}

/** @return array<string, mixed> the audit entry's changes */
function pfcAudit(string $orderId, string $action = 'sales.order.placed_for_customer'): array
{
    /** @var array<string, mixed> */
    return json_decode((string) DB::table('platform.audit_entries')->where('action', $action)->where('subject_id', $orderId)->value('changes'), true, 512, JSON_THROW_ON_ERROR);
}

/** The pieces left in the customer's cart in 'sa'. */
function pfcCartPieces(string $customer): int
{
    return (int) DB::table('sales.cart_lines AS l')->join('sales.carts AS c', 'c.id', '=', 'l.cart_id')->where('c.customer_id', $customer)->sum('l.quantity');
}

/** The store's gateway on (live keys checked by a stand-in), so Online is offered to individuals. */
function pfcGatewayOn(): void
{
    app()->instance(KeyTester::class, new class implements KeyTester
    {
        public function test(string $apiBase, #[SensitiveParameter] string $key, string $currencyCode): void {}
    });
    Sleep::fake();
    FakeMyFatoorah::install();
    Cx::asSuperAdmin(function (): void {
        app(ChangeKeysHandler::class)->handle(new ChangeKeys(Fx::storeId('sa'), 'LIVE', 'sk_key_ABC123', 'whsec_secret_1', '2030-12-31'));
        app(SwitchGatewayHandler::class)->handle(new SwitchGateway(Fx::storeId('sa'), true));
    });
}

describe('placing for a customer', function () {
    it('places the cart as it is, keeping who placed it, their note and who confirmed the terms, and empties the cart', function () {
        ['customer' => $customer, 'address' => $address, 'staff' => $staff] = pfcReady();
        $note = str_repeat('n', 500);
        $placed = pfcPlace(pfcQuote($customer, $address)->id, $note);
        $order = pfcOrder($placed->id);

        expect([$order['customer_id'], $order['placed_by'], $order['placed_note'], $order['terms_confirmed_by'], $order['way_to_pay'], $order['status']])
            ->toBe([$customer, $staff, $note, $staff, 'STAFF_CONTACT', 'PENDING_APPROVAL'])
            ->and($order['terms_policy_id'])->toBe(Cx::terms())
            ->and((int) $order['gross_subtotal_minor'])->toBe(250_00)
            ->and(DB::table('sales.order_history')->where('order_id', $placed->id)->where('kind', 'PLACED')->value('by'))->toBe($staff)
            ->and(pfcAudit($placed->id))->toMatchArray([
                'placed_by' => [null, $staff], 'placed_note' => [null, $note], 'terms_confirmed_by' => [null, $staff], 'passed' => [null, []],
            ])
            ->and(pfcCartPieces($customer))->toBe(0)
            ->and(DB::table('public.outbox_messages')->where('type', OrderPlaced::class)->count())->toBe(1);
    });

    it('carries no coupon and no points, whatever the cart holds (P18)', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        DB::table('sales.carts')->where('customer_id', $customer)->update(['coupon_code' => 'SAVE10']);
        $quote = pfcQuote($customer, $address);
        $order = pfcOrder(pfcPlace($quote->id)->id);

        expect([$quote->couponCode, $quote->usePoints, $quote->pointsUsed])->toBe([null, false, 0])
            ->and([$order['coupon_code'], $order['coupon_id'], (int) $order['points_used'], (int) $order['coupon_discount_minor']])->toBe([null, null, 0, 0]);
    });

    it('requires the note, 1 to 500 characters, before anything else (P27)', function (string $note) {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $quote = pfcQuote($customer, $address);

        expect(Pr::thrown(fn () => pfcPlace($quote->id, $note), InvalidSalesAttribute::class)->attribute)->toBe('note')
            ->and(DB::table('sales.orders')->count())->toBe(0);
    })->with(['empty' => [''], 'spaces' => ['   '], 'too long' => [str_repeat('n', 501)]]);

    it('requires the terms\' tick, "The customer agreed to the Terms by phone"', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();

        expect(fn () => pfcPlace(pfcQuote($customer, $address)->id, terms: false))->toThrow(TermsNotAccepted::class)
            ->and(DB::table('sales.orders')->count())->toBe(0);
    });
});

describe('the blockers staff may pass, each by its own tick (Q35, P28)', function () {
    it('passes the email not verified only with its tick', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        DB::table('access.customers')->where('id', $customer)->update(['email_verified_at' => null]);

        expect(app(QuoteRules::class)->blockers(StoreId::fromString(Fx::storeId('sa')), $customer))->toBe([OrderBlocker::EmailNotVerified]);

        $quote = pfcQuote($customer, $address);

        expect(Pr::thrown(fn () => pfcPlace($quote->id), BlockerNotPassed::class)->blocker)->toBe('EMAIL_NOT_VERIFIED')
            ->and(DB::table('sales.orders')->count())->toBe(0);

        $placed = pfcPlace($quote->id, email: true);

        expect(pfcOrder($placed->id)['placed_by'])->not->toBeNull()
            ->and(pfcAudit($placed->id)['passed'])->toBe([null, ['EMAIL_NOT_VERIFIED']]);
    });

    it('passes the waiting-orders limit only with its tick', function () {
        ['customer' => $customer, 'address' => $address, 'variants' => $variants, 'staff' => $staff] = pfcReady();
        Cx::asSuperAdmin(fn () => app(UpdateSettingHandler::class)->handle(new UpdateSetting(SalesSettings::WAITING_ORDERS, null, 1)));
        // The customer's own order waits for approval; their cart is filled again.
        Fx::actAsCustomer($customer);
        Cx::place(Cx::start($address)->id);
        Cx::add($variants[0], 1);
        Fx::actAsStaff($staff);

        expect(app(QuoteRules::class)->blockers(StoreId::fromString(Fx::storeId('sa')), $customer))->toBe([OrderBlocker::WaitingOrders]);

        $quote = pfcQuote($customer, $address);

        expect(Pr::thrown(fn () => pfcPlace($quote->id), BlockerNotPassed::class)->blocker)->toBe('WAITING_ORDERS');

        $placed = pfcPlace($quote->id, waiting: true);

        expect(pfcAudit($placed->id)['passed'])->toBe([null, ['WAITING_ORDERS']])
            ->and(DB::table('sales.orders')->where('customer_id', $customer)->where('status', 'PENDING_APPROVAL')->count())->toBe(2);
    });
});

describe('what staff never pass', function () {
    it('refuses the quote for each blocker never passed, as the customer\'s own checkout, and the placing of a quote made before it, every tick sent', function (string $accountType, Closure $spoil, OrderBlocker $blocker) {
        ['customer' => $customer, 'address' => $address, 'staff' => $staff] = pfcReady($accountType);

        // A company approved when quoted.
        if ($accountType === 'company') {
            Bx::approved($customer);
            Fx::actAsStaff($staff);
        }

        $before = pfcQuote($customer, $address);
        $spoil($customer);

        expect(app(QuoteRules::class)->blockers(StoreId::fromString(Fx::storeId('sa')), $customer))->toContain($blocker)
            ->and(fn () => pfcQuote($customer, $address))->toThrow(MayNotOrder::class)
            ->and(Pr::thrown(fn () => pfcPlace($before->id, email: true, waiting: true), QuoteChanged::class)->reason)->toBe('sales.may_not_order')
            ->and(DB::table('sales.orders')->count())->toBe(0);
    })->with([
        'a phone not confirmed, the switch off' => ['individual', fn (string $customer) => DB::table('access.customers')->where('id', $customer)->update(['phone_verified_at' => null]), OrderBlocker::PhoneNotAccepted],
        'no phone' => ['individual', fn (string $customer) => DB::table('access.customers')->where('id', $customer)->update(['phone' => null, 'phone_verified_at' => null]), OrderBlocker::PhoneNotAccepted],
        'a blocked account' => ['individual', fn (string $customer) => DB::table('access.customers')->where('id', $customer)->update(['status' => 'BLOCKED']), OrderBlocker::AccountBlocked],
        'a deleting account' => ['individual', fn (string $customer) => DB::table('access.customers')->where('id', $customer)->update(['deletion_scheduled_for' => CarbonImmutable::now()->addDays(14)]), OrderBlocker::AccountDeleting],
        'a company no longer approved' => ['company', fn (string $customer) => DB::table('b2b.companies')->where('customer_id', $customer)->update(['status' => 'SUSPENDED', 'status_before_suspension' => 'APPROVED', 'status_reason' => 'Papers out of date.']), OrderBlocker::CompanyNotApproved],
    ]);

    it('refuses placing in a store switched off since the quote, every tick sent', function () {
        $ready = Cx::ready(storeCode: 'eg');
        // The customer registered in 'sa': seen there.
        Fx::actAsStaff(Fx::staffWith([SalesPermissions::ORDER_PLACE_FOR_CUSTOMER, AccessPermissions::CUSTOMER_VIEW], ['eg', 'sa']));
        $store = Fx::storeId('eg');
        $shown = Cx::shown('eg');
        $quote = pfcQuote($ready['customer'], $ready['address'], storeCode: 'eg');
        Fx::asSystem(fn () => app(DeactivateStoreHandler::class)->handle(new DeactivateStore('eg')));

        expect(Pr::thrown(fn () => app(PlaceOrderHandler::class)->handle(new PlaceOrder($store, $quote->id, true, $shown, new ForCustomer('Asked by phone.', true, true))), QuoteChanged::class)->reason)->toBe('sales.may_not_order')
            ->and(DB::table('sales.orders')->count())->toBe(0);
    });

    it('refuses in a store switched off', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady(stores: ['sa', 'eg']);
        $store = Fx::storeId('eg');
        Fx::asSystem(fn () => app(DeactivateStoreHandler::class)->handle(new DeactivateStore('eg')));

        expect(app(QuoteRules::class)->blockers(StoreId::fromString($store), $customer))->toContain(OrderBlocker::StoreOff)
            ->and(fn () => app(StartCheckoutHandler::class)->handle(new StartCheckout($store, $address, false, null, null, null, $customer)))->toThrow(MayNotOrder::class);
    });

    it('lets a saved phone not confirmed order while the temporary switch is on', function () {
        config(['access.storefront.phone_without_code' => true]);
        ['customer' => $customer, 'address' => $address] = pfcReady();
        DB::table('access.customers')->where('id', $customer)->update(['phone_verified_at' => null]);

        expect(app(QuoteRules::class)->blockers(StoreId::fromString(Fx::storeId('sa')), $customer))->toBe([])
            ->and(pfcOrder(pfcPlace(pfcQuote($customer, $address)->id)->id)['placed_by'])->not->toBeNull();
    });

    it('refuses a company not approved in the store', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady('company');

        expect(app(QuoteRules::class)->blockers(StoreId::fromString(Fx::storeId('sa')), $customer))->toContain(OrderBlocker::CompanyNotApproved)
            ->and(fn () => pfcQuote($customer, $address))->toThrow(MayNotOrder::class);
    });

    it('refuses pieces out of stock', function () {
        ['customer' => $customer, 'address' => $address, 'variants' => $variants] = pfcReady();
        Ix::count('sa', [$variants[0] => 1]);

        expect(fn () => pfcQuote($customer, $address))->toThrow(NotOrderable::class);
    });

    it('refuses at placing what changed since the quote, as QuoteChanged, and places nothing', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $quote = pfcQuote($customer, $address);
        DB::table('access.customers')->where('id', $customer)->update(['status' => 'BLOCKED']);

        expect(Pr::thrown(fn () => pfcPlace($quote->id), QuoteChanged::class)->reason)->toBe('sales.may_not_order')
            ->and(DB::table('sales.orders')->count())->toBe(0);
    });
});

describe('who may place', function () {
    it('refuses staff without the job, and in another store', function (array $permissions, array $stores) {
        $strings = static fn (array $values): array => array_values(array_map(static fn (mixed $value): string => (string) $value, $values));
        ['customer' => $customer, 'address' => $address] = pfcReady(permissions: $strings($permissions), stores: $strings($stores));

        expect(fn () => pfcQuote($customer, $address))->toThrow(Unauthorized::class);
    })->with([
        'without the job' => [[AccessPermissions::CUSTOMER_VIEW, SalesPermissions::CART_VIEW, SalesPermissions::ORDER_EDIT], ['sa']],
        'the job in another store' => [[SalesPermissions::ORDER_PLACE_FOR_CUSTOMER, AccessPermissions::CUSTOMER_VIEW], ['eg']],
    ]);

    it('refuses placing without the job, even a quote built by someone who holds it', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $quote = pfcQuote($customer, $address);
        Fx::actAsStaff(Fx::staffWith([AccessPermissions::CUSTOMER_VIEW], ['sa']));

        expect(fn () => pfcPlace($quote->id))->toThrow(Unauthorized::class);
    });

    it('places only the quote this staff member built: never another\'s, nor the customer\'s own', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $staffQuote = pfcQuote($customer, $address);
        Fx::actAsCustomer($customer);
        $own = Cx::start($address);

        expect(fn () => Cx::place($staffQuote->id))->toThrow(QuoteNotFound::class);

        Fx::actAsStaff(Fx::staffWith([SalesPermissions::ORDER_PLACE_FOR_CUSTOMER, AccessPermissions::CUSTOMER_VIEW], ['sa']));

        expect(fn () => pfcPlace($staffQuote->id))->toThrow(QuoteNotFound::class)
            ->and(fn () => pfcPlace($own->id))->toThrow(QuoteNotFound::class)
            ->and(DB::table('sales.orders')->count())->toBe(0);
    });

    it('leaves the customer\'s own checkout as it was: their quote, never staff\'s, and their order with no one placing it', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $staffQuote = pfcQuote($customer, $address, 'STAFF_CONTACT');
        Fx::actAsCustomer($customer);
        $own = Cx::start($address);
        $placed = Cx::place($own->id);

        expect($own->id)->not->toBe($staffQuote->id)
            ->and([pfcOrder($placed->id)['placed_by'], pfcOrder($placed->id)['placed_note'], pfcOrder($placed->id)['terms_confirmed_by']])->toBe([null, null, null])
            ->and(DB::table('platform.audit_entries')->where('action', 'sales.order.placed_for_customer')->count())->toBe(0);
    });
});

describe('the ways to pay and the delivery', function () {
    it('places an Online order unpaid and sends the 60-minute pay-online link for its total at once (P17)', function () {
        pfcGatewayOn();
        ['customer' => $customer, 'address' => $address, 'staff' => $staff] = pfcReady();
        $quote = pfcQuote($customer, $address, 'ONLINE');
        $placed = pfcPlace($quote->id);
        $order = pfcOrder($placed->id);
        $request = DB::table('payments.requests')->where('order_id', $placed->id)->first();

        expect($quote->waysToPay[0]->value)->toBe('ONLINE')
            ->and([$order['way_to_pay'], (int) $order['paid_minor']])->toBe(['ONLINE', 0])
            ->and((int) $request?->amount_minor)->toBe((int) $order['order_total_minor'])
            ->and(CarbonImmutable::parse((string) $request?->expires_at)->diffInMinutes(CarbonImmutable::parse((string) $request?->created_at), true))->toEqual(60.0)
            ->and(DB::table('public.outbox_messages')->where('type', PaymentRequested::class)->count())->toBe(1)
            ->and(DB::table('sales.order_history')->where('order_id', $placed->id)->where('kind', 'PAYMENT_REQUESTED')->value('by'))->toBe($staff);
    });

    it('sends no link for another way', function () {
        pfcGatewayOn();
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $placed = pfcPlace(pfcQuote($customer, $address, 'STAFF_CONTACT')->id);

        expect(DB::table('payments.requests')->where('order_id', $placed->id)->count())->toBe(0);
    });

    it('delivers by the dealership of the area in a dealerships store, staff\'s contact only', function () {
        Dx::mode('DEALERSHIPS');
        $partner = Dx::partner('City Motors');
        Dx::serve($partner, [Dx::region()], 25_00);
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $quote = pfcQuote($customer, $address);
        $order = pfcOrder(pfcPlace($quote->id)->id);

        expect(array_map(static fn ($way): string => $way->value, $quote->waysToPay))->toBe(['STAFF_CONTACT'])
            ->and([$order['delivery_mode'], $order['dealership_partner_id'], $order['money_to'], $order['way_to_pay']])->toBe(['DEALERSHIPS', $partner, 'DEALERSHIP', 'STAFF_CONTACT']);
    });
});

describe('the order afterwards', function () {
    it('shows "Placed by" with the note on the staff order page, and on the PDF', function () {
        ['customer' => $customer, 'address' => $address, 'staff' => $staff] = pfcReady();
        $placed = pfcPlace(pfcQuote($customer, $address)->id, 'By phone, for her shop.');
        $name = (string) DB::table('access.staff_users')->where('id', $staff)->value('first_name');
        $view = Cx::asSuperAdmin(fn () => app(ViewOrderHandler::class)->handle(new ViewOrder($placed->id)));
        $pdf = Cx::asSuperAdmin(fn () => app(OrderPdfViews::class)->of(pfcOrder($placed->id), true));

        expect($view->placedBy?->name)->toContain($name)
            ->and([$view->placedBy?->note, $view->placedBy?->termsConfirmedBy, $pdf->extra?->placedBy])->toBe(['By phone, for her shop.', $view->placedBy?->name, $view->placedBy?->name]);
    });

    it('has no "Placed by" on the customer\'s own order', function () {
        ['address' => $address, 'customer' => $customer] = pfcReady();
        Fx::actAsCustomer($customer);
        $placed = Cx::place(Cx::start($address)->id);
        $view = Cx::asSuperAdmin(fn () => app(ViewOrderHandler::class)->handle(new ViewOrder($placed->id)));
        $pdf = Cx::asSuperAdmin(fn () => app(OrderPdfViews::class)->of(pfcOrder($placed->id), true));

        expect($view->placedBy)->toBeNull()->and($pdf->extra?->placedBy)->toBeNull();
    });

    it('tells the customer "Our team placed this order for you" through Sales\' read for C1', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $placed = pfcPlace(pfcQuote($customer, $address)->id);

        expect(app(SalesReports::class)->orderForMessage($placed->id, 'en')?->placedByStaff)->toBeTrue();
    });
});

describe('the cart and the quote', function () {
    it('places a cart once: a second staff quote of it is refused once the first is placed', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $first = pfcQuote($customer, $address);
        $second = pfcQuote($customer, $address);
        pfcPlace($first->id);

        expect(Pr::thrown(fn () => pfcPlace($second->id), QuoteChanged::class)->reason)->toBe('cart')
            ->and(DB::table('sales.orders')->where('customer_id', $customer)->count())->toBe(1);
    });

    it('refuses staff\'s quote once the customer placed their cart themselves', function () {
        ['customer' => $customer, 'address' => $address, 'staff' => $staff] = pfcReady();
        $staffQuote = pfcQuote($customer, $address);
        Fx::actAsCustomer($customer);
        Cx::place(Cx::start($address)->id);
        Fx::actAsStaff($staff);

        expect(Pr::thrown(fn () => pfcPlace($staffQuote->id), QuoteChanged::class)->reason)->toBe('cart')
            ->and(DB::table('sales.orders')->where('customer_id', $customer)->whereNotNull('placed_by')->count())->toBe(0);
    });

    it('places only for the customer the staff member\'s page named', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $quote = pfcQuote($customer, $address);
        $place = fn (string $named) => app(PlaceOrderHandler::class)->handle(new PlaceOrder(Fx::storeId('sa'), $quote->id, true, Cx::shown(), new ForCustomer('Asked by phone.', customerId: $named)));

        expect(fn () => $place(strtolower((string) Str::ulid())))->toThrow(QuoteNotFound::class)
            ->and(DB::table('sales.orders')->count())->toBe(0)
            ->and($place(strtoupper($customer))->number)->toBeString();
    });

    it('takes a tick sent for a blocker the customer does not have as nothing', function () {
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $placed = pfcPlace(pfcQuote($customer, $address)->id, email: true, waiting: true);

        expect(pfcAudit($placed->id)['passed'])->toBe([null, []]);
    });
});

describe('the pay-online link refused at placing', function () {
    it('refuses the placing whole, as a way to pay that moved, when the gateway went off or its key was rejected since the quote', function (Closure $spoil) {
        pfcGatewayOn();
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $quote = pfcQuote($customer, $address, 'ONLINE');
        $spoil();

        expect(Pr::thrown(fn () => pfcPlace($quote->id), QuoteChanged::class)->reason)->toBe('way_to_pay')
            ->and(DB::table('sales.orders')->count())->toBe(0)
            ->and(DB::table('payments.requests')->count())->toBe(0)
            ->and(pfcCartPieces($customer))->toBe(3);
    })->with([
        'switched off' => [fn () => Cx::asSuperAdmin(fn () => app(SwitchGatewayHandler::class)->handle(new SwitchGateway(Fx::storeId('sa'), false)))],
        'its key rejected' => [fn () => DB::table('payments.gateway_keys')->update(['rejected_at' => CarbonImmutable::now()])],
    ]);

    it('rolls the order back when Payments itself refuses the link', function () {
        pfcGatewayOn();
        ['customer' => $customer, 'address' => $address] = pfcReady();
        $quote = pfcQuote($customer, $address, 'ONLINE');
        // Payments as it is, but for the request, refused.
        $real = app(PaymentsApi::class);
        $payments = Mockery::mock(PaymentsApi::class);

        foreach ((new ReflectionClass(PaymentsApi::class))->getMethods() as $method) {
            $payments->shouldReceive($method->name)->andReturnUsing(fn (mixed ...$arguments): mixed => $real->{$method->name}(...$arguments))->byDefault();
        }

        $payments->shouldReceive('requestPayment')->andThrow(new NoOnlinePayment);
        app()->instance(PaymentsApi::class, $payments);

        $refused = Pr::thrown(fn () => pfcPlace($quote->id), QuoteChanged::class);

        expect([$refused->reason, $refused->getPrevious() === null ? null : $refused->getPrevious()::class])->toBe(['way_to_pay', NoOnlinePayment::class])
            ->and(DB::table('sales.orders')->count())->toBe(0)
            ->and(DB::table('public.outbox_messages')->where('type', OrderPlaced::class)->count())->toBe(0);
    });
});

describe('Access\'s rule and the staff blockers', function () {
    it('matches Customer::mayOrder for every state an account can be in, and passes exactly the email', function () {
        ['customer' => $customer] = pfcReady();
        $store = StoreId::fromString(Fx::storeId('sa'));
        $phone = (string) DB::table('access.customers')->where('id', $customer)->value('phone');
        $personal = static fn (array $blockers): array => array_values(array_filter($blockers, static fn (OrderBlocker $blocker): bool => ! in_array($blocker, [OrderBlocker::StoreOff, OrderBlocker::CompanyNotApproved, OrderBlocker::WaitingOrders], true)));
        $now = CarbonImmutable::now();
        $states = 0;

        foreach ([true, false] as $switch) {
            foreach (['ACTIVE', 'BLOCKED'] as $status) {
                foreach (['none', 'saved', 'confirmed'] as $phoneState) {
                    foreach ([true, false] as $deleting) {
                        foreach ([true, false] as $anonymized) {
                            config(['access.storefront.phone_without_code' => $switch]);
                            DB::table('access.customers')->where('id', $customer)->update([
                                'status' => $status,
                                'phone' => $phoneState === 'none' ? null : $phone,
                                'phone_verified_at' => $phoneState === 'confirmed' ? $now : null,
                                'deletion_scheduled_for' => $deleting ? $now->addDays(14) : null,
                                'anonymized_at' => $anonymized ? $now : null,
                            ]);
                            $state = "switch {$switch}, {$status}, phone {$phoneState}, deleting {$deleting}, anonymized {$anonymized}";

                            foreach ([true, false] as $email) {
                                DB::table('access.customers')->where('id', $customer)->update(['email_verified_at' => $email ? $now : null]);
                                $mayOrder = app(AccessApi::class)->customerMayOrder($customer);
                                $blockers = $personal(app(QuoteRules::class)->blockers($store, $customer) ?? []);

                                expect($blockers === [])->toBe($mayOrder, $state.", email {$email}")
                                    ->and(in_array(OrderBlocker::EmailNotVerified, $blockers, true))->toBe(! $email, $state);
                                $states++;
                            }

                            // Staff pass the email and nothing else: the customer's rule with the email verified.
                            $passed = array_values(array_filter($blockers, static fn (OrderBlocker $blocker): bool => ! $blocker->passable()));
                            DB::table('access.customers')->where('id', $customer)->update(['email_verified_at' => $now]);

                            expect($passed === [])->toBe(app(AccessApi::class)->customerMayOrder($customer), $state);
                        }
                    }
                }
            }
        }

        expect($states)->toBe(96);
    });
});

describe('a customer anonymized', function () {
    it('loses the note of the orders staff placed for them, once, whoever placed them kept', function () {
        ['customer' => $customer, 'address' => $address, 'staff' => $staff] = pfcReady();
        $placed = pfcPlace(pfcQuote($customer, $address)->id, 'Sara at 0501234567 asked by phone.');
        $event = new CustomerAnonymized((string) Str::uuid(), $customer, CarbonImmutable::now());

        app(ForgetCustomer::class)->handle($event);
        app(ForgetCustomer::class)->handle($event);

        expect([pfcOrder($placed->id)['placed_note'], pfcOrder($placed->id)['placed_by']])->toBe([PlacedByStaff::NOTE_FORGOTTEN, $staff]);
    });
});
