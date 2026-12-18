<?php

declare(strict_types=1);

use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Payments\Application\Settings\BankAccountSettings;
use Modules\Platform\Application\Command\AddPlace\AddPlace;
use Modules\Platform\Application\Command\AddPlace\AddPlaceHandler;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSetting;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSettingHandler;
use Modules\Platform\Public\Enums\PlaceKind;
use Modules\Sales\Application\Command\AllowShipUnpaid\AllowShipUnpaid;
use Modules\Sales\Application\Command\AllowShipUnpaid\AllowShipUnpaidHandler;
use Modules\Sales\Application\Command\ApproveOrder\ApproveOrder;
use Modules\Sales\Application\Command\ApproveOrder\ApproveOrderHandler;
use Modules\Sales\Application\Command\AssignDealership\AssignDealership;
use Modules\Sales\Application\Command\AssignDealership\AssignDealershipHandler;
use Modules\Sales\Application\Command\CorrectShipment\CorrectShipment;
use Modules\Sales\Application\Command\CorrectShipment\CorrectShipmentHandler;
use Modules\Sales\Application\Command\EditOrder\EditOrder;
use Modules\Sales\Application\Command\EditOrder\EditOrderHandler;
use Modules\Sales\Application\Command\HandToDealership\HandToDealership;
use Modules\Sales\Application\Command\HandToDealership\HandToDealershipHandler;
use Modules\Sales\Application\Command\MarkCameBack\MarkCameBack;
use Modules\Sales\Application\Command\MarkCameBack\MarkCameBackHandler;
use Modules\Sales\Application\Command\MarkDelivered\MarkDelivered;
use Modules\Sales\Application\Command\MarkDelivered\MarkDeliveredHandler;
use Modules\Sales\Application\Command\RequestReturn\RequestReturn;
use Modules\Sales\Application\Command\RequestReturn\RequestReturnHandler;
use Modules\Sales\Application\Command\SetCartCoupon\SetCartCoupon;
use Modules\Sales\Application\Command\SetCartCoupon\SetCartCouponHandler;
use Modules\Sales\Application\Command\SetShippingFee\SetShippingFee;
use Modules\Sales\Application\Command\SetShippingFee\SetShippingFeeHandler;
use Modules\Sales\Application\Command\ShipOrder\ShipOrder;
use Modules\Sales\Application\Command\ShipOrder\ShipOrderHandler;
use Modules\Sales\Application\Command\StartCheckout\StartCheckout;
use Modules\Sales\Application\Command\StartCheckout\StartCheckoutHandler;
use Modules\Sales\Application\Query\ListOrders\ListOrders;
use Modules\Sales\Application\Query\ListOrders\ListOrdersHandler;
use Modules\Sales\Application\Query\OrderPdf\OrderPdf;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfHandler;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfRenderer;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfView;
use Modules\Sales\Application\Query\ViewOwnOrder\ViewOwnOrder;
use Modules\Sales\Application\Query\ViewOwnOrder\ViewOwnOrderHandler;
use Modules\Sales\Application\Quote\QuoteShipping;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\InvalidOrderChange;
use Modules\Sales\Domain\Exception\InvalidSalesAttribute;
use Modules\Sales\Domain\Exception\NoDealership;
use Modules\Sales\Domain\Exception\NotShippable;
use Modules\Sales\Domain\Exception\QuoteChanged;
use Modules\Sales\Domain\Exception\ShippingFeeNotSet;
use Modules\Sales\Public\Contracts\SalesReports;
use Modules\Sales\Public\Enums\CustomerOrderStatus;
use Modules\Sales\Public\Enums\WayToPay;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealership;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealershipHandler;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryMode;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryModeHandler;
use Modules\Shipping\Application\Command\SetStaffContactOnly\SetStaffContactOnly;
use Modules\Shipping\Application\Command\SetStaffContactOnly\SetStaffContactOnlyHandler;
use Shared\Application\Unauthorized;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\B2B\Support\B2BFixtures as Bx;
use Tests\Modules\Promotions\Support\PromotionsFixtures as Pr;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;

use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
});

/*
| Checkout and the order in a dealerships store (changes-2026-12.md §3.4, §3.6, §3.7; picks P10, P13, P14, P25, P30; owner
| 2026-12-17): the dealership found by the address's city, else its region, else none ("to be arranged"); its fee in the
| total, or agreed, or to be set; the ways to pay with "staff contact only" On and Off; who receives the money fixed at
| placing; "review your order" when the mode, the dealership or the switch moved; staff assigning a dealership and handing
| the order over, unpaid when the money goes to the dealership; the customer's "With the dealership"; the PDF's and the
| messages' dealership; returns as today; and a carriers store as it was. Every helper is named after this file's subject.
*/

/**
 * A partner of kind Dealership of the 'sa' store, written as its editor leaves a draft; its id.
 *
 * @param  list<string>  $phones
 */
function dealershipOrdersPartner(string $nameEn, array $phones = ['+966500000001'], string $code = 'sa'): string
{
    $id = strtolower((string) Str::ulid());
    $store = Fx::storeId($code);
    $now = now();

    DB::table('content.partners')->insert(['id' => $id, 'store_id' => $store, 'kind' => 'DEALERSHIP', 'status' => 'DRAFT', 'phones' => json_encode($phones), 'created_at' => $now, 'updated_at' => $now]);
    DB::table('content.partner_translations')->insert([
        ['partner_id' => $id, 'locale' => 'ar', 'store_id' => $store, 'title' => "وكيل {$nameEn}", 'slug' => "ar-{$id}", 'body' => json_encode(['blocks' => []])],
        ['partner_id' => $id, 'locale' => 'en', 'store_id' => $store, 'title' => $nameEn, 'slug' => "en-{$id}", 'body' => json_encode(['blocks' => []])],
    ]);

    return $id;
}

/**
 * The partner's order side, as the Orders tab saves it.
 *
 * @param  list<array{fee: int|null, places: list<string>}>  $groups
 */
function dealershipOrdersSide(string $partner, array $groups, bool $active = true, string $code = 'sa'): void
{
    Cx::asSuperAdmin(function () use ($partner, $groups, $active, $code): void {
        $version = (int) (DB::table('shipping.dealerships')->where('partner_id', $partner)->value('version') ?? 0);
        app(SaveDealershipHandler::class)->handle(new SaveDealership(Fx::storeId($code), $partner, $version, ['orders@dealer.example'], 'ar', $active, null, $groups));
    });
}

function dealershipOrdersMode(string $mode, string $code = 'sa'): void
{
    Cx::asSuperAdmin(fn () => app(SetDeliveryModeHandler::class)->handle(new SetDeliveryMode(Fx::storeId($code), $mode)));
}

function dealershipOrdersStaffOnly(bool $on, string $code = 'sa'): void
{
    Cx::asSuperAdmin(fn () => app(SetStaffContactOnlyHandler::class)->handle(new SetStaffContactOnly(Fx::storeId($code), $on)));
}

/**
 * A checkout ready in the 'sa' store turned to dealerships ("staff contact only" On): the test region with a city in it,
 * the customer's address in that city when asked. Acting as the customer.
 *
 * @return array{customer: string, address: string, variants: list<string>, region: string, city: string}
 */
function dealershipOrdersReady(bool $inCity = true): array
{
    $ready = Cx::ready();
    $region = Cx::serve()['region'];
    $city = Cx::asSuperAdmin(fn (): string => app(AddPlaceHandler::class)->handle(new AddPlace('SA', PlaceKind::City->value, $region, 'مدينة الاختبار', 'Test City')));

    if ($inCity) {
        DB::table('access.addresses')->where('id', $ready['address'])->update(['city_id' => $city]);
    }

    dealershipOrdersMode('DEALERSHIPS');
    Fx::actAsCustomer($ready['customer']);

    return [...$ready, 'region' => $region, 'city' => $city];
}

function dealershipOrdersRow(string $order): ?stdClass
{
    return DB::table('sales.orders')->where('id', $order)->first();
}

/** Staff who approve and follow the store's orders, acting; the order approved. */
function dealershipOrdersApproved(string $order): void
{
    Fx::actAsStaff(Fx::staffWith([SalesPermissions::ORDER_APPROVE, SalesPermissions::ORDER_FULFIL, SalesPermissions::ORDER_VIEW, SalesPermissions::ORDER_EDIT], ['sa']));
    app(ApproveOrderHandler::class)->handle(new ApproveOrder($order));
}

function dealershipOrdersHand(string $order): void
{
    app(HandToDealershipHandler::class)->handle(new HandToDealership($order));
}

function dealershipOrdersAssign(string $order, string $partner): void
{
    app(AssignDealershipHandler::class)->handle(new AssignDealership($order, $partner));
}

/** The refusal's class, or its reason for `QuoteChanged`: "QuoteChanged:delivery_mode". */
function dealershipOrdersRefusal(callable $work): string
{
    try {
        $work();
    } catch (QuoteChanged $changed) {
        return 'QuoteChanged:'.$changed->reason;
    } catch (Throwable $error) {
        return $error::class;
    }

    return 'none';
}

describe('checkout picks the dealership by the area (§3.4)', function () {
    it('takes the city\'s dealership over the region\'s, with its fee in the total', function () {
        $ready = dealershipOrdersReady();
        $city = dealershipOrdersPartner('City Motors', ['+966500000001', '+966500000002']);
        $region = dealershipOrdersPartner('Region Motors');
        dealershipOrdersSide($city, [['fee' => 25_00, 'places' => [$ready['city']]]]);
        dealershipOrdersSide($region, [['fee' => 10_00, 'places' => [$ready['region']]]]);

        $quote = Cx::start($ready['address']);

        expect($quote->shipping->coverage)->toBe(QuoteShipping::DEALERSHIP)
            ->and($quote->shipping->dealership)->toBe(['partnerId' => $city, 'nameAr' => 'وكيل City Motors', 'nameEn' => 'City Motors', 'phones' => ['+966500000001', '+966500000002'], 'feeAgreed' => false])
            ->and($quote->shipping->pending())->toBeFalse()
            ->and($quote->totals->shipping->minorUnits)->toBe(25_00)
            ->and($quote->totals->orderTotal->minorUnits)->toBe($quote->totals->goodsTotal->minorUnits + $quote->totals->vat->minorUnits + 25_00)
            ->and($quote->moneyTo)->toBe('DEALERSHIP');

        $order = dealershipOrdersRow(Cx::place($quote->id)->id);

        expect([$order?->delivery_mode, $order?->dealership_partner_id, $order?->dealership_name_en, $order?->dealership_name_ar, json_decode((string) $order?->dealership_phones, true)])
            ->toBe(['DEALERSHIPS', $city, 'City Motors', 'وكيل City Motors', ['+966500000001', '+966500000002']])
            ->and([(bool) $order?->dealership_fee_agreed, $order?->money_to, (int) $order?->shipping_fee_minor, (bool) $order?->shipping_fee_pending, $order?->ordered_carrier_id])
            ->toBe([false, 'DEALERSHIP', 25_00, false, null]);
    });

    it('takes the region\'s dealership for an address with no city, its fee agreed: nothing in the total', function () {
        $ready = dealershipOrdersReady(inCity: false);
        $region = dealershipOrdersPartner('Region Motors');
        dealershipOrdersSide($region, [['fee' => null, 'places' => [$ready['region']]]]);

        $quote = Cx::start($ready['address']);

        expect($quote->shipping->coverage)->toBe(QuoteShipping::DEALERSHIP)
            ->and($quote->shipping->dealership['partnerId'] ?? null)->toBe($region)
            ->and($quote->shipping->feeAgreed())->toBeTrue()
            ->and($quote->shipping->pending())->toBeFalse()
            ->and($quote->totals->shipping->minorUnits)->toBe(0)
            ->and($quote->totals->orderTotal->minorUnits)->toBe($quote->totals->goodsTotal->minorUnits + $quote->totals->vat->minorUnits);

        $order = dealershipOrdersRow(Cx::place($quote->id)->id);

        expect([(bool) $order?->dealership_fee_agreed, (int) $order?->shipping_fee_minor, (bool) $order?->shipping_fee_pending])->toBe([true, 0, false]);
    });

    it('takes the order where no dealership serves the area: to be arranged, the fee to be set, staff contact alone', function () {
        $ready = dealershipOrdersReady();
        dealershipOrdersStaffOnly(false);
        // A dealership switched off serves nothing.
        dealershipOrdersSide(dealershipOrdersPartner('Sleeping Motors'), [['fee' => 5_00, 'places' => [$ready['region']]]], active: false);

        $quote = Cx::start($ready['address']);

        expect($quote->shipping->coverage)->toBe(QuoteShipping::TO_ARRANGE)
            ->and($quote->shipping->dealership)->toBeNull()
            ->and($quote->shipping->pending())->toBeTrue()
            ->and($quote->waysToPay)->toBe([WayToPay::StaffContact])
            ->and($quote->moneyTo)->toBe('STORE');

        $order = dealershipOrdersRow(Cx::place($quote->id)->id);

        expect([$order?->delivery_mode, $order?->dealership_partner_id, (bool) $order?->shipping_fee_pending, (int) $order?->shipping_fee_minor, $order?->money_to])
            ->toBe(['DEALERSHIPS', null, true, 0, 'STORE']);
    });
});

describe('the ways to pay and who receives the money (§3.6)', function () {
    beforeEach(function () {
        // Bank transfer switched on for individuals, the account filled in: offered in a store whose money comes to us.
        Cx::asSuperAdmin(function (): void {
            app(UpdateSettingHandler::class)->handle(new UpdateSetting('payments.ways.individual.transfer', 'sa', true));
            app(UpdateSettingHandler::class)->handle(new UpdateSetting(BankAccountSettings::IBAN, 'sa', 'GB82 WEST 1234 5698 7654 32'));
            app(UpdateSettingHandler::class)->handle(new UpdateSetting(BankAccountSettings::BANK, 'sa', 'Al Noor Bank'));
            app(UpdateSettingHandler::class)->handle(new UpdateSetting(BankAccountSettings::HOLDER, 'sa', 'TouchWood Trading'));
        });
    });

    it('offers staff contact alone with the switch On, over the six switches; the switches with it Off', function () {
        $ready = dealershipOrdersReady();
        dealershipOrdersSide(dealershipOrdersPartner('City Motors'), [['fee' => 25_00, 'places' => [$ready['city']]]]);

        expect(Cx::start($ready['address'])->waysToPay)->toBe([WayToPay::StaffContact]);

        dealershipOrdersStaffOnly(false);
        Fx::actAsCustomer($ready['customer']);
        $quote = app(StartCheckoutHandler::class)->handle(new StartCheckout(Fx::storeId('sa'), $ready['address'], false, null, null));

        expect($quote->waysToPay)->toBe([WayToPay::BankTransfer, WayToPay::StaffContact])
            ->and($quote->moneyTo)->toBe('STORE');
    });

    it('fixes who receives the money at placing, unchanged when the switch flips after', function () {
        $ready = dealershipOrdersReady();
        dealershipOrdersSide(dealershipOrdersPartner('City Motors'), [['fee' => 25_00, 'places' => [$ready['city']]]]);
        $order = Cx::place(Cx::start($ready['address'])->id)->id;

        dealershipOrdersStaffOnly(false);

        expect(dealershipOrdersRow($order)?->money_to)->toBe('DEALERSHIP');

        dealershipOrdersMode('CARRIERS');

        expect([dealershipOrdersRow($order)?->money_to, dealershipOrdersRow($order)?->delivery_mode])->toBe(['DEALERSHIP', 'DEALERSHIPS']);
    });
});

describe('placing checks the delivery again (P10)', function () {
    it('refuses with "review your order" when the mode, the dealership, its fee or the switch changed since', function (string $change, string $reason) {
        $ready = dealershipOrdersReady();
        $city = dealershipOrdersPartner('City Motors');
        dealershipOrdersSide($city, [['fee' => 25_00, 'places' => [$ready['city']]]]);
        $quote = Cx::start($ready['address']);

        match ($change) {
            'mode' => dealershipOrdersMode('CARRIERS'),
            'fee' => dealershipOrdersSide($city, [['fee' => 30_00, 'places' => [$ready['city']]]]),
            'dealership' => (function () use ($city, $ready): void {
                dealershipOrdersSide($city, [['fee' => 25_00, 'places' => []]]);
                dealershipOrdersSide(dealershipOrdersPartner('Other Motors'), [['fee' => 25_00, 'places' => [$ready['city']]]]);
            })(),
            'switch' => dealershipOrdersStaffOnly(false),
            default => throw new LogicException("No change {$change}."),
        };
        Fx::actAsCustomer($ready['customer']);

        expect(dealershipOrdersRefusal(fn () => Cx::place($quote->id)))->toBe($reason)
            ->and(DB::table('sales.orders')->count())->toBe(0);
    })->with([
        'the mode' => ['mode', 'QuoteChanged:delivery_mode'],
        'the fee' => ['fee', 'QuoteChanged:dealership'],
        'the dealership' => ['dealership', 'QuoteChanged:dealership'],
        'the switch' => ['switch', 'QuoteChanged:money_to'],
    ]);

    it('refuses a carriers quote once the store turned to dealerships', function () {
        $ready = Cx::ready();
        $quote = Cx::start($ready['address']);
        dealershipOrdersMode('DEALERSHIPS');
        Fx::actAsCustomer($ready['customer']);

        expect(dealershipOrdersRefusal(fn () => Cx::place($quote->id)))->toBe('QuoteChanged:delivery_mode');
    });
});

describe('following the order (§3.7)', function () {
    it('assigns only a switched-on dealership of the store, changes it until handed over, audited', function () {
        $ready = dealershipOrdersReady();
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        $first = dealershipOrdersPartner('First Motors', ['+966500000009']);
        $second = dealershipOrdersPartner('Second Motors');
        $off = dealershipOrdersPartner('Off Motors');
        $egypt = dealershipOrdersPartner('Cairo Motors', code: 'eg');
        dealershipOrdersSide($first, []);
        dealershipOrdersSide($second, []);
        dealershipOrdersSide($off, [], active: false);
        dealershipOrdersSide($egypt, [], code: 'eg');
        dealershipOrdersApproved($order);

        expect(dealershipOrdersRefusal(fn () => dealershipOrdersAssign($order, $off)))->toBe(InvalidSalesAttribute::class)
            ->and(dealershipOrdersRefusal(fn () => dealershipOrdersAssign($order, $egypt)))->toBe(InvalidSalesAttribute::class)
            ->and(dealershipOrdersRefusal(fn () => dealershipOrdersAssign($order, strtolower((string) Str::ulid()))))->toBe(InvalidSalesAttribute::class)
            // No dealership yet: not handed over.
            ->and(dealershipOrdersRefusal(fn () => dealershipOrdersHand($order)))->toBe(NoDealership::class);

        dealershipOrdersAssign($order, $first);
        dealershipOrdersAssign($order, $second);

        $row = dealershipOrdersRow($order);
        expect([$row?->dealership_partner_id, $row?->dealership_name_en, $row?->money_to])->toBe([$second, 'Second Motors', 'DEALERSHIP'])
            ->and(Fx::audits('sales.order.dealership_assigned', $order))->toBe(2)
            ->and(DB::table('sales.order_history')->where('order_id', $order)->where('kind', 'DEALERSHIP_ASSIGNED')->count())->toBe(2)
            // Still "to be arranged" for its fee: set by staff, once, before it is handed over.
            ->and(dealershipOrdersRefusal(fn () => dealershipOrdersHand($order)))->toBe(ShippingFeeNotSet::class);

        app(SetShippingFeeHandler::class)->handle(new SetShippingFee($order, 15_00, 'Agreed with Second Motors'));

        expect(dealershipOrdersRefusal(fn () => app(SetShippingFeeHandler::class)->handle(new SetShippingFee($order, 20_00, 'Again'))))->toBe(InvalidOrderChange::class);

        dealershipOrdersHand($order);

        expect(dealershipOrdersRefusal(fn () => dealershipOrdersAssign($order, $first)))->toBe(InvalidOrderChange::class);
    });

    it('refuses to assign a dealership to a carrier order', function () {
        $ready = Cx::ready();
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        $dealer = dealershipOrdersPartner('First Motors');
        dealershipOrdersSide($dealer, []);
        dealershipOrdersApproved($order);

        expect(dealershipOrdersRefusal(fn () => dealershipOrdersAssign($order, $dealer)))->toBe(InvalidOrderChange::class)
            ->and(dealershipOrdersRefusal(fn () => dealershipOrdersHand($order)))->toBe(InvalidOrderChange::class);
    });

    it('hands over unpaid when the money goes to the dealership, then Delivered: "With the dealership" before', function () {
        $ready = dealershipOrdersReady();
        dealershipOrdersSide(dealershipOrdersPartner('City Motors', ['+966500000001']), [['fee' => 25_00, 'places' => [$ready['city']]]]);
        $placed = Cx::place(Cx::start($ready['address'])->id);
        $order = $placed->id;
        dealershipOrdersApproved($order);

        expect(dealershipOrdersRefusal(fn () => app(ShipOrderHandler::class)->handle(new ShipOrder($order, otherCarrier: 'SMSA'))))->toBe(InvalidOrderChange::class);

        dealershipOrdersHand($order);

        $row = dealershipOrdersRow($order);
        expect([$row?->shipment_status, $row?->carrier_en, $row?->carrier_ar, $row?->carrier_id, $row?->tracking_number, (int) $row?->paid_minor])
            ->toBe(['SHIPPED', 'City Motors', 'وكيل City Motors', null, null, 0])
            ->and(Fx::audits('sales.order.handed_to_dealership', $order))->toBe(1)
            ->and(dealershipOrdersRefusal(fn () => dealershipOrdersHand($order)))->toBe(InvalidOrderChange::class);

        Fx::actAsCustomer($ready['customer']);
        $own = app(ViewOwnOrderHandler::class)->handle(new ViewOwnOrder($placed->number));

        expect($own->status)->toBe(CustomerOrderStatus::WithDealership)
            ->and($own->delivery?->name('en'))->toBe('City Motors')
            ->and($own->delivery?->phones)->toBe(['+966500000001'])
            // The message's dealership lines (Ops writes them where the carrier's are).
            ->and(app(SalesReports::class)->orderForMessage($order, 'en'))->toMatchObject(['byDealership' => true, 'dealership' => 'City Motors', 'dealershipPhones' => ['+966500000001'], 'dealershipFeeAgreed' => false]);
    });

    it('refuses to hand over unpaid when the money comes to the store, unless shipping unpaid is allowed', function () {
        $ready = dealershipOrdersReady();
        dealershipOrdersStaffOnly(false);
        dealershipOrdersSide(dealershipOrdersPartner('City Motors'), [['fee' => 25_00, 'places' => [$ready['city']]]]);
        Fx::actAsCustomer($ready['customer']);
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        dealershipOrdersApproved($order);

        expect(dealershipOrdersRow($order)?->money_to)->toBe('STORE')
            ->and(dealershipOrdersRefusal(fn () => dealershipOrdersHand($order)))->toBe(NotShippable::class);

        app(AllowShipUnpaidHandler::class)->handle(new AllowShipUnpaid($order, true));
        dealershipOrdersHand($order);

        expect(dealershipOrdersRow($order)?->shipment_status)->toBe('SHIPPED');
    });

    it('marks a handed-over order delivered, or came back, as any shipped order; and returns it as today', function (string $end) {
        $ready = dealershipOrdersReady();
        dealershipOrdersSide(dealershipOrdersPartner('City Motors'), [['fee' => 25_00, 'places' => [$ready['city']]]]);
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        dealershipOrdersApproved($order);
        dealershipOrdersHand($order);

        if ($end === 'came back') {
            app(MarkCameBackHandler::class)->handle(new MarkCameBack($order, []));

            expect([dealershipOrdersRow($order)?->status, dealershipOrdersRow($order)?->shipment_status])->toBe(['UNDELIVERED', 'CAME_BACK']);

            return;
        }

        app(MarkDeliveredHandler::class)->handle(new MarkDelivered($order));
        expect([dealershipOrdersRow($order)?->status, dealershipOrdersRow($order)?->shipment_status])->toBe(['COMPLETED', 'DELIVERED']);

        // Q1 (a): the same return flow as a carrier order's.
        Fx::actAsCustomer($ready['customer']);
        $line = (string) DB::table('sales.order_lines')->where('order_id', $order)->where('is_gift', false)->value('id');
        $return = app(RequestReturnHandler::class)->handle(new RequestReturn($order, 'CHANGED_MIND', null, [['orderLineId' => $line, 'quantity' => 1]]));

        expect(DB::table('sales.returns')->where('id', $return)->value('status'))->toBe('REQUESTED');
    })->with(['delivered', 'came back']);
});

describe('what staff read (§3.7, §6.2)', function () {
    it('lists the orders to arrange, and puts the dealership and who receives the money in the PDF', function () {
        $ready = dealershipOrdersReady();
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        dealershipOrdersApproved($order);

        $list = app(ListOrdersHandler::class)->handle(new ListOrders(Fx::storeId('sa'), 'TO_ARRANGE', null, '', null, counted: true));

        expect(array_map(static fn ($row): string => $row->orderId, $list->orders))->toBe([$order])
            ->and($list->counts['TO_ARRANGE'])->toBe(1);

        $spy = new class implements OrderPdfRenderer
        {
            public ?OrderPdfView $seen = null;

            public function render(OrderPdfView $order, string $locale): string
            {
                $this->seen = $order;

                return '%PDF';
            }
        };
        app()->instance(OrderPdfRenderer::class, $spy);
        $pdf = fn () => app(OrderPdfHandler::class)->handle(new OrderPdf($order, 'en'));

        $pdf();
        expect($spy->seen?->extra?->delivery?->toArrange())->toBeTrue()
            ->and($spy->seen?->extra?->delivery?->moneyTo)->toBe('DEALERSHIP')
            ->and($spy->seen?->shippingFeePending)->toBeTrue();

        $dealer = dealershipOrdersPartner('City Motors', ['+966500000001']);
        dealershipOrdersSide($dealer, []);
        dealershipOrdersAssign($order, $dealer);
        $pdf();

        expect($spy->seen?->extra?->delivery?->toArrange())->toBeFalse()
            ->and($spy->seen?->extra?->delivery?->name('en'))->toBe('City Motors')
            ->and($spy->seen?->extra?->delivery?->phones)->toBe(['+966500000001'])
            ->and(app(ListOrdersHandler::class)->handle(new ListOrders(Fx::storeId('sa'), 'TO_ARRANGE', null, '', null, counted: true))->orders)->toBe([]);
    });
});

describe('a carriers store (regression)', function () {
    it('quotes, places and ships as before: carriers, the store', function () {
        $ready = Cx::ready();
        $quote = Cx::start($ready['address']);

        expect([$quote->shipping->mode, $quote->shipping->coverage, $quote->moneyTo])->toBe([QuoteShipping::CARRIERS, QuoteShipping::SERVED, 'STORE']);

        $order = Cx::place($quote->id)->id;
        $row = dealershipOrdersRow($order);

        expect([$row?->delivery_mode, $row?->dealership_partner_id, (bool) $row?->dealership_fee_agreed, $row?->money_to])->toBe(['CARRIERS', null, false, 'STORE']);

        dealershipOrdersApproved($order);
        DB::table('sales.orders')->where('id', $order)->update(['paid_minor' => DB::raw('due_minor')]);
        app(ShipOrderHandler::class)->handle(new ShipOrder($order, otherCarrier: 'SMSA'));

        expect(app(SalesReports::class)->orderForMessage($order, 'en'))->toMatchObject(['byDealership' => false, 'dealership' => null]);
    });
});

/** A second address of the customer in the store, in this city of the test region. */
function dealershipOrdersAddressIn(string $customer, string $region, ?string $city): string
{
    $address = Bx::savedAddress($customer, 'sa', 'Home', 'Olaya Street');
    DB::table('access.addresses')->where('id', $address)->update(['region_id' => $region, 'city_id' => $city]);

    return $address;
}

function dealershipOrdersCity(string $region, string $nameEn): string
{
    return Cx::asSuperAdmin(fn (): string => app(AddPlaceHandler::class)->handle(new AddPlace('SA', PlaceKind::City->value, $region, "{$nameEn} ع", $nameEn)));
}

describe('the review\'s round (2026-12-17)', function () {
    it('treats a dealership fee in another currency than the store\'s as to be set: staff contact alone, the dealership kept', function () {
        $ready = dealershipOrdersReady();
        dealershipOrdersStaffOnly(false);
        $city = dealershipOrdersPartner('City Motors');
        dealershipOrdersSide($city, [['fee' => 25_00, 'places' => [$ready['city']]]]);
        DB::table('shipping.dealership_fee_groups')->where('partner_id', $city)->update(['currency_code' => 'EGP']);
        Fx::actAsCustomer($ready['customer']);

        $quote = Cx::start($ready['address']);

        expect([$quote->shipping->coverage, $quote->shipping->pending(), $quote->shipping->feeAgreed(), $quote->shipping->dealership['partnerId'] ?? null])
            ->toBe([QuoteShipping::TO_ARRANGE, true, false, $city])
            ->and($quote->waysToPay)->toBe([WayToPay::StaffContact])
            ->and($quote->totals->shipping->minorUnits)->toBe(0);

        $row = dealershipOrdersRow(Cx::place($quote->id)->id);

        expect([$row?->dealership_partner_id, (bool) $row?->shipping_fee_pending, (bool) $row?->dealership_fee_agreed])->toBe([$city, true, false]);
    });

    it('never makes a dealership fee free above the store\'s free-shipping amount (an open question for the owner)', function () {
        $ready = dealershipOrdersReady();
        dealershipOrdersSide(dealershipOrdersPartner('City Motors'), [['fee' => 25_00, 'places' => [$ready['city']]]]);
        Cx::freeForAll(1_00);
        Fx::actAsCustomer($ready['customer']);

        expect(Cx::start($ready['address'])->totals->shipping->minorUnits)->toBe(25_00);
    });

    it('takes an address move only to an area with the order\'s own dealership and fee', function () {
        $ready = dealershipOrdersReady();
        $dealer = dealershipOrdersPartner('City Motors');
        $other = dealershipOrdersPartner('Other Motors');
        $sameCity = dealershipOrdersCity($ready['region'], 'Same Fee City');
        $dearCity = dealershipOrdersCity($ready['region'], 'Dear City');
        $otherCity = dealershipOrdersCity($ready['region'], 'Other City');
        dealershipOrdersSide($dealer, [['fee' => 25_00, 'places' => [$ready['city'], $sameCity]], ['fee' => 40_00, 'places' => [$dearCity]]]);
        dealershipOrdersSide($other, [['fee' => 25_00, 'places' => [$otherCity]]]);
        Fx::actAsCustomer($ready['customer']);
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        $same = dealershipOrdersAddressIn($ready['customer'], $ready['region'], $sameCity);
        $dear = dealershipOrdersAddressIn($ready['customer'], $ready['region'], $dearCity);
        $elsewhere = dealershipOrdersAddressIn($ready['customer'], $ready['region'], $otherCity);
        dealershipOrdersApproved($order);
        $lines = [['variantId' => $ready['variants'][0], 'mode' => 'RETAIL', 'quantity' => 2], ['variantId' => $ready['variants'][1], 'mode' => 'RETAIL', 'quantity' => 1]];
        $edit = fn (string $address) => app(EditOrderHandler::class)->handle(new EditOrder($order, 'Moved', $lines, $address));

        expect(dealershipOrdersRefusal(fn () => $edit($dear)))->toBe(InvalidSalesAttribute::class)
            ->and(dealershipOrdersRefusal(fn () => $edit($elsewhere)))->toBe(InvalidSalesAttribute::class);

        $edit($same);
        $row = dealershipOrdersRow($order);
        /** @var array<string, mixed> $address */
        $address = json_decode((string) $row?->address, true);

        expect([$address['cityId'] ?? null, $row?->dealership_partner_id, (int) $row?->shipping_fee_minor, $row?->ordered_carrier_id])->toBe([$sameCity, $dealer, 25_00, null]);
    });

    it('edits a dealership order\'s lines keeping its fee and flags, the VAT and what is due following', function (bool $agreed) {
        $ready = dealershipOrdersReady();
        dealershipOrdersSide(dealershipOrdersPartner('City Motors'), [['fee' => $agreed ? null : 25_00, 'places' => [$ready['city']]]]);
        Fx::actAsCustomer($ready['customer']);
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        $before = dealershipOrdersRow($order);
        dealershipOrdersApproved($order);

        app(EditOrderHandler::class)->handle(new EditOrder($order, 'Fewer', [['variantId' => $ready['variants'][0], 'mode' => 'RETAIL', 'quantity' => 1], ['variantId' => $ready['variants'][1], 'mode' => 'RETAIL', 'quantity' => 1]]));
        $row = dealershipOrdersRow($order);

        expect((int) $row?->goods_total_minor)->toBeLessThan((int) $before?->goods_total_minor)
            ->and((int) $row?->vat_minor)->toBeLessThan((int) $before?->vat_minor)
            ->and((int) $row?->order_total_minor)->toBe((int) $row?->goods_total_minor + (int) $row?->vat_minor + ($agreed ? 0 : 25_00))
            ->and((int) $row?->due_minor)->toBe((int) $row?->order_total_minor)
            ->and([(int) $row?->shipping_fee_minor, (bool) $row?->shipping_fee_pending, (bool) $row?->dealership_fee_agreed, $row?->delivery_mode, $row?->money_to])
            ->toBe([$agreed ? 0 : 25_00, false, $agreed, 'DEALERSHIPS', 'DEALERSHIP']);
    })->with(['a fee set' => [false], 'agreed' => [true]]);

    it('lets staff set a dealership order\'s fee only while it is to be arranged', function (string $case) {
        $ready = dealershipOrdersReady();
        $dealer = dealershipOrdersPartner('City Motors');
        dealershipOrdersSide($dealer, $case === 'to arrange' ? [] : [['fee' => $case === 'agreed' ? null : 25_00, 'places' => [$ready['city']]]]);
        Fx::actAsCustomer($ready['customer']);
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        dealershipOrdersApproved($order);
        $set = fn () => app(SetShippingFeeHandler::class)->handle(new SetShippingFee($order, 15_00, 'Agreed by phone'));

        expect(dealershipOrdersRefusal($set))->toBe($case === 'to arrange' ? 'none' : InvalidOrderChange::class);
    })->with(['to arrange', 'agreed', 'set']);

    it('refuses Ship, Correct Shipment, and the hand-over without a dealership or with its fee to be set', function () {
        $ready = dealershipOrdersReady();
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        $dealer = dealershipOrdersPartner('City Motors');
        dealershipOrdersSide($dealer, []);
        dealershipOrdersApproved($order);

        expect(dealershipOrdersRefusal(fn () => app(ShipOrderHandler::class)->handle(new ShipOrder($order, otherCarrier: 'SMSA'))))->toBe(InvalidOrderChange::class)
            ->and(dealershipOrdersRefusal(fn () => dealershipOrdersHand($order)))->toBe(NoDealership::class);

        dealershipOrdersAssign($order, $dealer);

        expect(dealershipOrdersRefusal(fn () => dealershipOrdersHand($order)))->toBe(ShippingFeeNotSet::class)
            ->and(DB::table('sales.order_history')->where('order_id', $order)->where('kind', 'DEALERSHIP_ASSIGNED')->value('detail'))
            ->json()->toMatchArray(['partnerId' => $dealer, 'before' => null, 'feeBefore' => 'TO_BE_SET', 'feeAfter' => 'TO_BE_SET']);

        app(SetShippingFeeHandler::class)->handle(new SetShippingFee($order, 0, 'Free from the dealership'));
        dealershipOrdersHand($order);

        expect(dealershipOrdersRefusal(fn () => app(CorrectShipmentHandler::class)->handle(new CorrectShipment($order, otherCarrier: 'SMSA'))))->toBe(InvalidOrderChange::class);
    });

    it('refuses an assignment by staff without the job in the store', function () {
        $ready = dealershipOrdersReady();
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        $dealer = dealershipOrdersPartner('City Motors');
        dealershipOrdersSide($dealer, []);
        Fx::actAsStaff(Fx::staffWith([SalesPermissions::ORDER_VIEW, SalesPermissions::ORDER_EDIT], ['sa']));

        expect(dealershipOrdersRefusal(fn () => dealershipOrdersAssign($order, $dealer)))->toBe(Unauthorized::class);

        Fx::actAsStaff(Fx::staffWith([SalesPermissions::ORDER_FULFIL], ['eg']));

        expect(dealershipOrdersRefusal(fn () => dealershipOrdersAssign($order, $dealer)))->not->toBe('none')
            ->and(dealershipOrdersRow($order)?->dealership_partner_id)->toBeNull();
    });

    it('keeps a carriers order a carriers order after the store turns to dealerships: shipped by a carrier', function () {
        $ready = Cx::ready();
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        dealershipOrdersMode('DEALERSHIPS');
        dealershipOrdersApproved($order);
        DB::table('sales.orders')->where('id', $order)->update(['paid_minor' => DB::raw('due_minor')]);

        expect(dealershipOrdersRefusal(fn () => dealershipOrdersHand($order)))->toBe(InvalidOrderChange::class);

        app(ShipOrderHandler::class)->handle(new ShipOrder($order, otherCarrier: 'SMSA'));

        expect([dealershipOrdersRow($order)?->delivery_mode, dealershipOrdersRow($order)?->carrier_en, dealershipOrdersRow($order)?->money_to])->toBe(['CARRIERS', 'SMSA', 'STORE']);
    });

    it('adds the dealership fee to an order with a coupon, after the discount', function () {
        $ready = dealershipOrdersReady();
        dealershipOrdersSide(dealershipOrdersPartner('City Motors'), [['fee' => 25_00, 'places' => [$ready['city']]]]);
        Pr::ceiling(100);
        Pr::coupon('SUMMER-15');
        Fx::actAsCustomer($ready['customer']);
        app(SetCartCouponHandler::class)->handle(new SetCartCoupon(Fx::storeId('sa'), 'SUMMER-15'));

        $quote = Cx::start($ready['address']);

        expect($quote->totals->couponDiscount->minorUnits)->toBeGreaterThan(0)
            ->and($quote->totals->shipping->minorUnits)->toBe(25_00)
            ->and($quote->totals->orderTotal->minorUnits)->toBe($quote->totals->goodsTotal->minorUnits + $quote->totals->vat->minorUnits + 25_00);

        $row = dealershipOrdersRow(Cx::place($quote->id)->id);

        expect([(int) $row?->shipping_fee_minor, $row?->coupon_code, (int) $row?->order_total_minor])->toBe([25_00, 'SUMMER-15', $quote->totals->orderTotal->minorUnits]);
    });
});
