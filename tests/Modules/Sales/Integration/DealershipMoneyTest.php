<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Access\Domain\ValueObject\RoleLevel;
use Modules\Ops\Application\DailyReport\DailyReportReader;
use Modules\Platform\Application\Command\AddPlace\AddPlace;
use Modules\Platform\Application\Command\AddPlace\AddPlaceHandler;
use Modules\Platform\Public\Contracts\HomeMoneyChoice;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Dto\HomeScope;
use Modules\Platform\Public\Enums\HomeMoney;
use Modules\Platform\Public\Enums\HomePeriod;
use Modules\Sales\Application\Command\AcceptReturn\AcceptReturn;
use Modules\Sales\Application\Command\AcceptReturn\AcceptReturnHandler;
use Modules\Sales\Application\Command\ApproveOrder\ApproveOrder;
use Modules\Sales\Application\Command\ApproveOrder\ApproveOrderHandler;
use Modules\Sales\Application\Command\AssignDealership\AssignDealership;
use Modules\Sales\Application\Command\AssignDealership\AssignDealershipHandler;
use Modules\Sales\Application\Command\CancelOrder\CancelOrder;
use Modules\Sales\Application\Command\CancelOrder\CancelOrderHandler;
use Modules\Sales\Application\Command\CompleteReturn\CompleteReturn;
use Modules\Sales\Application\Command\CompleteReturn\CompleteReturnHandler;
use Modules\Sales\Application\Command\HandToDealership\HandToDealership;
use Modules\Sales\Application\Command\HandToDealership\HandToDealershipHandler;
use Modules\Sales\Application\Command\MarkDelivered\MarkDelivered;
use Modules\Sales\Application\Command\MarkDelivered\MarkDeliveredHandler;
use Modules\Sales\Application\Command\MarkPaidToDealership\MarkPaidToDealership;
use Modules\Sales\Application\Command\MarkPaidToDealership\MarkPaidToDealershipHandler;
use Modules\Sales\Application\Command\ReceiveReturn\ReceiveReturn;
use Modules\Sales\Application\Command\ReceiveReturn\ReceiveReturnHandler;
use Modules\Sales\Application\Command\RecordPayment\RecordPayment;
use Modules\Sales\Application\Command\RecordPayment\RecordPaymentHandler;
use Modules\Sales\Application\Command\RecordRefund\RecordRefund;
use Modules\Sales\Application\Command\RecordRefund\RecordRefundHandler;
use Modules\Sales\Application\Command\RefundThroughDealership\RefundThroughDealership;
use Modules\Sales\Application\Command\RefundThroughDealership\RefundThroughDealershipHandler;
use Modules\Sales\Application\Command\RequestOrderPayment\RequestOrderPayment;
use Modules\Sales\Application\Command\RequestOrderPayment\RequestOrderPaymentHandler;
use Modules\Sales\Application\Command\RequestReturn\RequestReturn;
use Modules\Sales\Application\Command\RequestReturn\RequestReturnHandler;
use Modules\Sales\Application\Command\ShipOrder\ShipOrder;
use Modules\Sales\Application\Command\ShipOrder\ShipOrderHandler;
use Modules\Sales\Application\Command\VoidMoneyRecord\VoidMoneyRecord;
use Modules\Sales\Application\Command\VoidMoneyRecord\VoidMoneyRecordHandler;
use Modules\Sales\Application\Query\Home\SalesHomeReads;
use Modules\Sales\Application\Query\ViewReturn\ViewReturn;
use Modules\Sales\Application\Query\ViewReturn\ViewReturnHandler;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\DealershipHasMoney;
use Modules\Sales\Domain\Exception\InvalidOrderChange;
use Modules\Sales\Domain\Exception\InvalidSalesAttribute;
use Modules\Sales\Domain\Exception\MoneyComesToStore;
use Modules\Sales\Domain\Exception\MoneyGoesToDealership;
use Modules\Sales\Domain\Exception\NoDealership;
use Modules\Sales\Domain\Exception\OrderNotFound;
use Modules\Sales\Domain\Exception\RefundTooLarge;
use Modules\Sales\Presentation\Home\OrdersFigureCard;
use Modules\Sales\Presentation\Home\SalesFigureCard;
use Modules\Sales\Presentation\Http\Resource\DealershipsReportPages;
use Modules\Sales\Public\Contracts\SalesReports;
use Modules\Sales\Public\Enums\MoneyScope;
use Modules\Sales\Public\Events\PaymentRecorded;
use Modules\Sales\Public\Events\RefundRecorded;
use Modules\Shipping\Application\Query\ViewDealership\ViewDealershipHandler;
use Modules\Shipping\Application\ShippingPermissions;
use Modules\Shipping\Presentation\Http\Resource\DealershipPages;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Ops\Support\ReportFixtures as Rx;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;
use Tests\Modules\Sales\Support\DealershipFixtures as Dx;
use Tests\TestCase;

use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    app()->setLocale('en');
});

/*
| Money in a dealerships store (changes-2026-12.md §3.6, §3.7, §3.8; owner 2026-12-17, R2-10 (a), R2-11 (a), R4-2 (c),
| R5-1 (a); picks P15, P16, P24, P25): "Paid to the dealership" settles what is due without being money we received;
| "Refund through the dealership", a return's refund included; the reports' All / Site / Dealerships adding up; each
| dealership's money on its page and side by side; the home's choice; the daily report's line; a carriers store as it was.
| The clock is TestCase::FROZEN_AT: Monday 2 November 2026, 15:00 in Riyadh.
*/

const DEALERSHIP_MONEY_DAY = '2026-11-02';

/** Staff of 'sa' who approve, follow, record money and manage returns, acting. */
function dealershipMoneyStaff(): string
{
    $staff = Fx::staffWith([SalesPermissions::ORDER_VIEW, SalesPermissions::ORDER_APPROVE, SalesPermissions::ORDER_FULFIL, SalesPermissions::PAYMENT_RECORD, SalesPermissions::RETURN_MANAGE, SalesPermissions::ORDER_EDIT, SalesPermissions::ORDER_CANCEL], ['sa']);
    Fx::actAsStaff($staff);

    return $staff;
}

function dealershipMoneyRow(string $order): stdClass
{
    return DB::table('sales.orders')->where('id', $order)->first() ?? throw new LogicException('No such order.');
}

/** What the order still owes, as the screen sends it: "248.00". */
function dealershipMoneyOwed(string $order): string
{
    $row = dealershipMoneyRow($order);

    return number_format(((int) $row->due_minor - (int) $row->paid_minor + (int) $row->refunded_minor) / 100, 2, '.', '');
}

function dealershipMoneyPaid(string $order, ?string $amount = null): string
{
    return app(MarkPaidToDealershipHandler::class)->handle(new MarkPaidToDealership($order, $amount ?? dealershipMoneyOwed($order), DEALERSHIP_MONEY_DAY, 'Confirmed by phone', (string) Str::uuid()));
}

function dealershipMoneyRefusal(callable $work): string
{
    try {
        $work();
    } catch (Throwable $error) {
        return $error::class;
    }

    return 'none';
}

/**
 * One piece of the order's first line returned, received and completed, as staff; the refund it owes.
 *
 * @param  array{order: string, customer: string}  $placed
 */
function dealershipMoneyReturned(array $placed): int
{
    Fx::actAsCustomer($placed['customer']);
    $line = (string) DB::table('sales.order_lines')->where('order_id', $placed['order'])->where('is_gift', false)->orderBy('id')->value('id');
    $return = app(RequestReturnHandler::class)->handle(new RequestReturn($placed['order'], 'CHANGED_MIND', null, [['orderLineId' => $line, 'quantity' => 1]]));
    dealershipMoneyStaff();
    app(AcceptReturnHandler::class)->handle(new AcceptReturn($return));
    app(ReceiveReturnHandler::class)->handle(new ReceiveReturn($return, [['orderLineId' => $line, 'received' => 1, 'restocked' => 1]]));

    return app(CompleteReturnHandler::class)->handle(new CompleteReturn($return));
}

function dealershipMoneyEvents(string $type): int
{
    return DB::table('public.outbox_messages')->where('type', $type)->count();
}

function dealershipMoneyStore(): StoreId
{
    return StoreId::fromString(Fx::storeId('sa'));
}

describe('paid to the dealership (§3.6 #1)', function () {
    it('settles what is due, recorded with the staff member, the day and the note, audited - and is no money we received', function () {
        $mixed = Dx::mixed();
        $order = $mixed['dealership']['order'];
        $staff = dealershipMoneyStaff();
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($order));
        $due = (int) dealershipMoneyRow($order)->due_minor;

        $record = dealershipMoneyPaid($order);

        $row = dealershipMoneyRow($order);
        $payment = DB::table('sales.payments')->where('id', $record)->first();
        $reports = app(SalesReports::class);
        $day = new DateTimeImmutable(DEALERSHIP_MONEY_DAY);

        expect([$row->money_to, (int) $row->paid_minor, $due > 0])->toBe(['DEALERSHIP', $due, true])
            ->and([$payment?->way, (int) $payment?->amount_minor, $payment?->recorded_by, $payment?->note, $payment?->happened_on])->toBe(['DEALERSHIP', $due, $staff, 'Confirmed by phone', DEALERSHIP_MONEY_DAY])
            // Every rule that reads paid and due: the order is paid, nothing is owed.
            ->and($reports->orderForMessage($order, 'en'))->toMatchObject(['paymentStatus' => 'PAID'])
            ->and($reports->orderForMessage($order, 'en')?->due?->minorUnits)->toBe(0)
            ->and(Fx::audits('sales.payment.recorded', $record))->toBe(1)
            ->and(DB::table('sales.order_history')->where('order_id', $order)->where('kind', 'PAYMENT_RECORDED')->count())->toBe(1)
            // Not money we received: no message to the customer, and never in the store's money.
            ->and(dealershipMoneyEvents(PaymentRecorded::class))->toBe(0)
            ->and($reports->moneyOn(dealershipMoneyStore(), $day, $day, MoneyScope::Site)->payments)->toBe([])
            ->and(array_map(static fn ($way): array => [$way->way, $way->amount->minorUnits], $reports->moneyOn(dealershipMoneyStore(), $day, $day)->payments))->toBe([['DEALERSHIP', $due]])
            ->and(array_map(static fn ($way): array => [$way->way, $way->amount->minorUnits], $reports->moneyOn(dealershipMoneyStore(), $day, $day, MoneyScope::Dealerships)->payments))->toBe([['DEALERSHIP', $due]]);

        // Paid: it may be handed over, then delivered, as any paid order.
        app(HandToDealershipHandler::class)->handle(new HandToDealership($order));
        app(MarkDeliveredHandler::class)->handle(new MarkDelivered($order));

        expect(dealershipMoneyRow($order)->status)->toBe('COMPLETED');
    });

    it('takes an amount up to what is owed, never above it, and nothing once nothing is owed', function () {
        $mixed = Dx::mixed();
        $order = $mixed['dealership']['order'];
        dealershipMoneyStaff();
        $due = (int) dealershipMoneyRow($order)->due_minor;

        expect(dealershipMoneyRefusal(fn () => dealershipMoneyPaid($order, number_format(($due + 1) / 100, 2, '.', ''))))->toBe(InvalidSalesAttribute::class);

        dealershipMoneyPaid($order, '10.00');

        expect((int) dealershipMoneyRow($order)->paid_minor)->toBe(10_00)
            ->and(app(SalesReports::class)->orderForMessage($order, 'en'))->toMatchObject(['paymentStatus' => 'PARTLY_PAID']);

        dealershipMoneyPaid($order);

        expect((int) dealershipMoneyRow($order)->paid_minor)->toBe($due)
            ->and(dealershipMoneyRefusal(fn () => dealershipMoneyPaid($order, '1.00')))->toBe(InvalidOrderChange::class);
    });

    it('refuses an order whose money comes to the store, one with no dealership yet, and staff without the job', function () {
        $mixed = Dx::mixed();
        // Placed where no dealership serves (P25): the money still goes to the dealership, none is assigned.
        DB::table('shipping.dealership_areas')->delete();
        $unassigned = Dx::order();
        $staff = dealershipMoneyStaff();

        expect(dealershipMoneyRow($unassigned['order'])->money_to)->toBe('DEALERSHIP')
            ->and(dealershipMoneyRow($unassigned['order'])->dealership_partner_id)->toBeNull()
            ->and(dealershipMoneyRefusal(fn () => dealershipMoneyPaid($mixed['site']['order'])))->toBe(MoneyComesToStore::class)
            ->and(dealershipMoneyRefusal(fn () => dealershipMoneyPaid($unassigned['order'], '1.00')))->toBe(NoDealership::class)
            ->and(dealershipMoneyRefusal(fn () => app(RefundThroughDealershipHandler::class)->handle(new RefundThroughDealership($mixed['site']['order'], '1.00', DEALERSHIP_MONEY_DAY, null, (string) Str::uuid()))))->toBe(MoneyComesToStore::class);

        // Once one is assigned, it may be marked paid.
        app(AssignDealershipHandler::class)->handle(new AssignDealership($unassigned['order'], $mixed['partner']));
        dealershipMoneyPaid($unassigned['order']);

        expect(dealershipMoneyRow($unassigned['order'])->paid_minor)->toBe(dealershipMoneyRow($unassigned['order'])->due_minor);

        // Without sales.payment.record in the store.
        Fx::actAsStaff(Fx::staffWith([SalesPermissions::ORDER_VIEW, SalesPermissions::ORDER_FULFIL], ['sa']));
        expect(dealershipMoneyRefusal(fn () => dealershipMoneyPaid($mixed['dealership']['order'])))->toBe(Unauthorized::class);
        // Holding it in another store only: an order of a store not covered is no order.
        Fx::actAsStaff(Fx::staffWith([SalesPermissions::PAYMENT_RECORD], ['eg']));
        expect(dealershipMoneyRefusal(fn () => dealershipMoneyPaid($mixed['dealership']['order'])))->toBe(OrderNotFound::class);
        Fx::actAsStaff($staff);
    });

    it('keeps Record Payment, Record Refund and Request Payment for money we receive: refused on a dealership\'s order', function () {
        $mixed = Dx::mixed();
        $order = $mixed['dealership']['order'];
        dealershipMoneyStaff();
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($order));

        expect(dealershipMoneyRefusal(fn () => app(RecordPaymentHandler::class)->handle(new RecordPayment($order, 'BANK_TRANSFER', 'T-1', null, DEALERSHIP_MONEY_DAY, (string) Str::uuid()))))->toBe(MoneyGoesToDealership::class)
            ->and(dealershipMoneyRefusal(fn () => app(RequestOrderPaymentHandler::class)->handle(new RequestOrderPayment($order))))->toBe(MoneyGoesToDealership::class);

        // The site's order takes them as before.
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($mixed['site']['order']));
        app(RecordPaymentHandler::class)->handle(new RecordPayment($mixed['site']['order'], 'BANK_TRANSFER', 'T-2', null, DEALERSHIP_MONEY_DAY, (string) Str::uuid()));

        expect(dealershipMoneyEvents(PaymentRecorded::class))->toBe(1)
            ->and(dealershipMoneyRefusal(fn () => app(RecordRefundHandler::class)->handle(new RecordRefund($order, '1.00', 'OTHER', null, 'cash', DEALERSHIP_MONEY_DAY, (string) Str::uuid()))))->toBe(MoneyGoesToDealership::class);
    });
});

describe('the dealership and its money (§3.6)', function () {
    it('keeps the dealership while money was paid to it or refunded through it; voided, it may change', function () {
        $mixed = Dx::mixed();
        $order = $mixed['dealership']['order'];
        $other = Dx::partner('Desert Motors');
        Dx::serve($other, [Cx::asSuperAdmin(fn (): string => app(AddPlaceHandler::class)->handle(new AddPlace('SA', 'REGION', null, 'منطقة أخرى', 'Other Region')))]);
        dealershipMoneyStaff();
        $paid = dealershipMoneyPaid($order);

        expect(dealershipMoneyRefusal(fn () => app(AssignDealershipHandler::class)->handle(new AssignDealership($order, $other))))->toBe(DealershipHasMoney::class);

        // Voided: the order owes again, its money no longer the dealership's, and the dealership may change.
        app(VoidMoneyRecordHandler::class)->handle(new VoidMoneyRecord('PAYMENT', $paid, 'Entered on the wrong order'));
        $day = new DateTimeImmutable(DEALERSHIP_MONEY_DAY);

        expect((int) dealershipMoneyRow($order)->paid_minor)->toBe(0)
            ->and(app(SalesReports::class)->moneyOn(dealershipMoneyStore(), $day, $day, MoneyScope::Dealerships)->payments)->toBe([])
            ->and(Fx::audits('sales.payment.voided', $paid))->toBe(1);

        app(AssignDealershipHandler::class)->handle(new AssignDealership($order, $other));

        expect(dealershipMoneyRow($order)->dealership_partner_id)->toBe($other);
    });
});

describe('refund through the dealership (§3.6 #2, §3.7 Q1 (a))', function () {
    it('records the refund settled between the customer and the dealership, audited, apart from ours, never above what is held', function () {
        $mixed = Dx::mixed();
        $order = $mixed['dealership']['order'];
        dealershipMoneyStaff();
        dealershipMoneyPaid($order);
        $paid = (int) dealershipMoneyRow($order)->paid_minor;

        expect(dealershipMoneyRefusal(fn () => app(RefundThroughDealershipHandler::class)->handle(new RefundThroughDealership($order, number_format(($paid + 1) / 100, 2, '.', ''), DEALERSHIP_MONEY_DAY, null, (string) Str::uuid()))))
            ->toBe(RefundTooLarge::class);

        $refund = app(RefundThroughDealershipHandler::class)->handle(new RefundThroughDealership($order, '20.00', DEALERSHIP_MONEY_DAY, 'Paid back in the showroom', (string) Str::uuid()));
        $day = new DateTimeImmutable(DEALERSHIP_MONEY_DAY);

        expect(DB::table('sales.refunds')->where('id', $refund)->first(['way', 'amount_minor', 'note']))->toEqual((object) ['way' => 'DEALERSHIP', 'amount_minor' => 20_00, 'note' => 'Paid back in the showroom'])
            ->and((int) dealershipMoneyRow($order)->refunded_minor)->toBe(20_00)
            ->and(Fx::audits('sales.refund.recorded', $refund))->toBe(1)
            ->and(dealershipMoneyEvents(RefundRecorded::class))->toBe(0)
            ->and(app(SalesReports::class)->moneyOn(dealershipMoneyStore(), $day, $day, MoneyScope::Site)->refunds)->toBe([]);
    });

    it('records a dealership order\'s return refund through the dealership; the return page says so', function () {
        $mixed = Dx::mixed();
        $order = $mixed['dealership']['order'];
        dealershipMoneyStaff();
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($order));
        dealershipMoneyPaid($order);
        app(HandToDealershipHandler::class)->handle(new HandToDealership($order));
        app(MarkDeliveredHandler::class)->handle(new MarkDelivered($order));
        Fx::actAsCustomer($mixed['dealership']['customer']);
        $line = (string) DB::table('sales.order_lines')->where('order_id', $order)->where('is_gift', false)->orderBy('id')->value('id');
        $return = app(RequestReturnHandler::class)->handle(new RequestReturn($order, 'CHANGED_MIND', null, [['orderLineId' => $line, 'quantity' => 1]]));
        dealershipMoneyStaff();
        app(AcceptReturnHandler::class)->handle(new AcceptReturn($return));
        app(ReceiveReturnHandler::class)->handle(new ReceiveReturn($return, [['orderLineId' => $line, 'received' => 1, 'restocked' => 1]]));
        $owed = app(CompleteReturnHandler::class)->handle(new CompleteReturn($return));

        expect(app(ViewReturnHandler::class)->handle(new ViewReturn($return))->moneyTo)->toBe('DEALERSHIP')
            ->and(dealershipMoneyRefusal(fn () => app(RecordRefundHandler::class)->handle(new RecordRefund($order, number_format($owed / 100, 2, '.', ''), 'OTHER', null, 'cash', DEALERSHIP_MONEY_DAY, (string) Str::uuid()))))->toBe(MoneyGoesToDealership::class);

        app(RefundThroughDealershipHandler::class)->handle(new RefundThroughDealership($order, number_format($owed / 100, 2, '.', ''), DEALERSHIP_MONEY_DAY, null, (string) Str::uuid()));

        expect(app(SalesReports::class)->orderForMessage($order, 'en'))->toMatchObject(['paymentStatus' => 'PAID'])
            ->and((int) DB::table('sales.refunds')->where('order_id', $order)->where('way', 'DEALERSHIP')->sum('amount_minor'))->toBe($owed);
    });
});

describe('the reports keep the site\'s money and the dealerships\' apart (§3.8)', function () {
    it('adds Site and Dealerships up to All in every figure the dashboard and the daily report read, returns and refunds included', function () {
        $mixed = Dx::mixed();
        // A dealership order paid to its dealership, then cancelled: its money stays the dealership's, the order never counts.
        $cancelled = Dx::order()['order'];
        dealershipMoneyStaff();
        dealershipMoneyPaid($cancelled);
        app(CancelOrderHandler::class)->handle(new CancelOrder($cancelled, 'The customer changed their mind'));
        // Each of the other two delivered, a piece returned and its refund recorded - ours, and through the dealership.
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($mixed['site']['order']));
        app(RecordPaymentHandler::class)->handle(new RecordPayment($mixed['site']['order'], 'BANK_TRANSFER', 'T-1', null, DEALERSHIP_MONEY_DAY, (string) Str::uuid()));
        app(ShipOrderHandler::class)->handle(new ShipOrder($mixed['site']['order'], otherCarrier: 'SMSA', trackingNumber: 'T-1'));
        app(MarkDeliveredHandler::class)->handle(new MarkDelivered($mixed['site']['order']));
        $siteRefund = dealershipMoneyReturned($mixed['site']);
        app(RecordRefundHandler::class)->handle(new RecordRefund($mixed['site']['order'], number_format($siteRefund / 100, 2, '.', ''), 'OTHER', null, 'cash', DEALERSHIP_MONEY_DAY, (string) Str::uuid()));
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($mixed['dealership']['order']));
        dealershipMoneyPaid($mixed['dealership']['order']);
        app(HandToDealershipHandler::class)->handle(new HandToDealership($mixed['dealership']['order']));
        app(MarkDeliveredHandler::class)->handle(new MarkDelivered($mixed['dealership']['order']));
        $dealershipRefund = dealershipMoneyReturned($mixed['dealership']);
        app(RefundThroughDealershipHandler::class)->handle(new RefundThroughDealership($mixed['dealership']['order'], number_format($dealershipRefund / 100, 2, '.', ''), DEALERSHIP_MONEY_DAY, null, (string) Str::uuid()));
        $reports = app(SalesReports::class);
        $home = app(SalesHomeReads::class);
        $store = dealershipMoneyStore();
        $from = CarbonImmutable::parse('2026-11-01 00:00', 'Asia/Riyadh');
        $to = CarbonImmutable::parse(TestCase::FROZEN_AT)->addMinutes(30);
        $day = new DateTimeImmutable(DEALERSHIP_MONEY_DAY);
        $figures = static function (MoneyScope $scope) use ($reports, $home, $store, $from, $to, $day): array {
            $counts = $reports->counts($store, $from, $to, $scope);
            $revenue = array_sum(array_map(static fn ($one): int => $one->revenue->minorUnits, $reports->revenueByDay($store, $from, $to, $scope)));
            $orders = array_sum(array_map(static fn ($one): int => $one->orders, $reports->revenueByDay($store, $from, $to, $scope)));
            $moved = $reports->moneyOn($store, $day, $day, $scope);
            $paid = array_sum(array_map(static fn ($way): int => $way->amount->minorUnits, $moved->payments));
            $refunded = array_sum(array_map(static fn ($way): int => $way->amount->minorUnits, $moved->refunds));
            $byDay = array_sum(array_map(static fn ($one): int => array_sum(array_map(static fn ($way): int => $way->amount->minorUnits, $one->payments)), $reports->moneyByDay($store, $day, $day, $scope)));
            $byDayRefunds = array_sum(array_map(static fn ($one): int => array_sum(array_map(static fn ($way): int => $way->amount->minorUnits, $one->refunds)), $reports->moneyByDay($store, $day, $day, $scope)));
            $revenueRefunds = array_sum(array_map(static fn ($one): int => $one->refunds->minorUnits, $reports->revenueByDay($store, $from, $to, $scope)));
            $units = array_sum(array_map(static fn ($row): int => $row->units, $reports->productSales($store, $from, $to, null, 1000, $scope)->rows));
            $totals = $reports->productSalesTotals($store, $from, $to, $scope);
            $net = array_sum(array_map(static fn ($row): int => $row->revenue->minorUnits, $reports->productNetSales($store, $from, $to, null, 1000, $scope)->rows));
            $audience = $home->byAudience($store, 'SAR', $from, $to, $scope);
            $now = $home->ordersNow($store, $scope);

            return [
                'placed' => $counts->placed, 'counted' => $counts->counted, 'cancelled' => $counts->cancelled, 'revenue' => $revenue, 'orders' => $orders, 'paid' => $paid, 'byDay' => $byDay,
                'refunded' => $refunded, 'byDayRefunds' => $byDayRefunds, 'revenueRefunds' => $revenueRefunds,
                'units' => $units, 'unitsTotal' => $totals->units, 'goodsTotal' => $totals->revenue->minorUnits, 'net' => $net,
                'individuals' => $audience->individuals->minorUnits, 'waiting' => $now->waiting, 'toShip' => $now->toShip,
                'recent' => count($home->recentOrders($store, 50, $scope)),
            ];
        };

        [$all, $site, $dealerships] = [$figures(MoneyScope::All), $figures(MoneyScope::Site), $figures(MoneyScope::Dealerships)];

        foreach ($all as $name => $value) {
            expect($site[$name] + $dealerships[$name])->toBe($value, $name);
        }

        $cancelledPaid = (int) dealershipMoneyRow($cancelled)->paid_minor;

        expect([$site['placed'], $dealerships['placed'], $all['placed']])->toBe([1, 2, 3])
            ->and([$site['counted'], $dealerships['counted'], $dealerships['cancelled']])->toBe([1, 1, 1])
            ->and($site['revenue'])->toBeGreaterThan(0)
            ->and($dealerships['revenue'])->toBeGreaterThan(0)
            ->and($site['paid'])->toBe((int) dealershipMoneyRow($mixed['site']['order'])->paid_minor)
            // The cancelled order's money paid to the dealership is still the dealership's.
            ->and($cancelledPaid)->toBeGreaterThan(0)
            ->and($dealerships['paid'])->toBe((int) dealershipMoneyRow($mixed['dealership']['order'])->paid_minor + $cancelledPaid)
            ->and([$site['refunded'], $dealerships['refunded']])->toBe([$siteRefund, $dealershipRefund])
            ->and([$site['revenueRefunds'] > 0, $dealerships['revenueRefunds'] > 0])->toBe([true, true]);

        // The Dealerships report adds up to the dashboard's Dealerships figures (the cancelled order's money included).
        $report = app(DealershipsReportPages::class)->report('sa', '2026-11-01', DEALERSHIP_MONEY_DAY);

        expect([$report->total->orders, $report->total->paidTo->minor, $report->total->refundsThrough->minor])
            ->toBe([$dealerships['counted'], $dealerships['paid'], $dealerships['refunded']]);
    });
});

describe('each dealership\'s money (§3.8 #1, #2)', function () {
    it('reads its orders, what it was paid and the refunds through it over the days asked, on its page and side by side', function () {
        $mixed = Dx::mixed();
        $order = $mixed['dealership']['order'];
        $other = Dx::partner('Desert Motors');
        Dx::serve($other, [Cx::asSuperAdmin(fn (): string => app(AddPlaceHandler::class)->handle(new AddPlace('SA', 'REGION', null, 'منطقة أخرى', 'Other Region')))]);
        dealershipMoneyStaff();
        dealershipMoneyPaid($order);
        app(RefundThroughDealershipHandler::class)->handle(new RefundThroughDealership($order, '5.00', DEALERSHIP_MONEY_DAY, null, (string) Str::uuid()));
        $row = dealershipMoneyRow($order);
        $reports = app(SalesReports::class);

        $today = $reports->dealershipMoney(dealershipMoneyStore(), new DateTimeImmutable('2026-11-01'), new DateTimeImmutable(DEALERSHIP_MONEY_DAY));
        $before = $reports->dealershipMoney(dealershipMoneyStore(), new DateTimeImmutable('2026-10-01'), new DateTimeImmutable('2026-10-31'));

        expect(array_map(static fn ($one): array => [$one->partnerId, $one->nameEn, $one->orders, $one->ordersTotal->minorUnits, $one->paidTo->minorUnits, $one->refundsThrough->minorUnits], $today))
            ->toBe([[$mixed['partner'], 'City Motors', 1, (int) $row->order_total_minor, (int) $row->paid_minor, 5_00]])
            ->and($before)->toBe([]);

        // Its page, for staff who see the store's money too; the days in the address.
        Fx::actAsStaff(Fx::staffWith([ShippingPermissions::CARRIERS_MANAGE, SalesPermissions::ORDER_VIEW], ['sa'], RoleLevel::Admin));
        $page = app(DealershipPages::class)->dealership('sa', $mixed['partner'], app(ViewDealershipHandler::class), '2026-11-01', DEALERSHIP_MONEY_DAY);
        $older = app(DealershipPages::class)->dealership('sa', $mixed['partner'], app(ViewDealershipHandler::class), '2026-10-01', '2026-10-31');
        $default = app(DealershipPages::class)->dealership('sa', $mixed['partner'], app(ViewDealershipHandler::class));

        expect([$page->money?->orders, $page->money?->paidTo->minor, $page->money?->refundsThrough->minor, $page->money?->from, $page->money?->to])
            ->toBe([1, (int) $row->paid_minor, 5_00, '2026-11-01', DEALERSHIP_MONEY_DAY])
            ->and([$older->money?->orders, $older->money?->paidTo->minor])->toBe([0, 0])
            // This month so far to start with.
            ->and([$default->money?->from, $default->money?->to])->toBe(['2026-11-01', DEALERSHIP_MONEY_DAY]);

        // Side by side: every dealership switched on, the one with nothing too, then their total.
        $report = app(DealershipsReportPages::class)->report('sa', '2026-11-01', DEALERSHIP_MONEY_DAY);

        expect(array_map(static fn ($one): array => [$one->name, $one->orders, $one->paidTo->minor], $report->rows))->toBe([
            ['City Motors', 1, (int) $row->paid_minor],
            ['Desert Motors', 0, 0],
        ])
            ->and([$report->total->orders, $report->total->paidTo->minor, $report->total->refundsThrough->minor])->toBe([1, (int) $row->paid_minor, 5_00])
            ->and($report->byDealerships)->toBeTrue()
            ->and(app(DealershipsReportPages::class)->report('sa', '2026-10-01', '2026-10-31')->total->orders)->toBe(0);

        // Without the store's money: the page shows no Money block, and the report is refused.
        Fx::actAsStaff(Fx::staffWith([ShippingPermissions::CARRIERS_MANAGE], ['sa'], RoleLevel::Admin));
        expect(app(DealershipPages::class)->dealership('sa', $mixed['partner'], app(ViewDealershipHandler::class))->money)->toBeNull()
            ->and(dealershipMoneyRefusal(fn () => app(DealershipsReportPages::class)->report('sa', null, null)))->toBe(Unauthorized::class);
    });
});

describe('the Dealerships report\'s Unassigned row (§3.8 #2)', function () {
    it('counts only the orders whose money goes to a dealership, those with none yet as Unassigned, adding up to the Dealerships scope', function () {
        $mixed = Dx::mixed();
        // Staff contact only Off: an order delivered by the dealership whose money comes to us - never the dealership's.
        Dx::staffOnly(false);
        $toStore = Dx::order()['order'];
        Dx::staffOnly(true);
        // No dealership serves the area any more: placed with none, its money still the dealership's (P25).
        DB::table('shipping.dealership_areas')->delete();
        $unassigned = Dx::order()['order'];
        dealershipMoneyStaff();
        $from = CarbonImmutable::parse('2026-11-01 00:00', 'Asia/Riyadh');
        $to = CarbonImmutable::parse(TestCase::FROZEN_AT)->addMinutes(30);
        $counted = app(SalesReports::class)->counts(dealershipMoneyStore(), $from, $to, MoneyScope::Dealerships)->counted;

        $report = app(DealershipsReportPages::class)->report('sa', '2026-11-01', DEALERSHIP_MONEY_DAY);

        expect([dealershipMoneyRow($toStore)->money_to, dealershipMoneyRow($toStore)->dealership_partner_id])->toBe(['STORE', $mixed['partner']])
            ->and(dealershipMoneyRow($unassigned)->dealership_partner_id)->toBeNull()
            ->and(array_map(static fn ($row): array => [$row->partnerId, $row->name, $row->orders], $report->rows))->toBe([
                [$mixed['partner'], 'City Motors', 1],
                [null, 'Unassigned (no dealership yet)', 1],
            ])
            ->and($report->total->orders)->toBe($counted)
            ->and($counted)->toBe(2);
    });
});

describe('the home\'s All / Site / Dealerships (§3.8 #3, P15, P24)', function () {
    it('is offered only when the scope holds a store delivering by dealerships, and its Sales follow it', function () {
        dealershipMoneyStaff();
        $choice = app(HomeMoneyChoice::class);
        $sa = HomeScope::store(dealershipMoneyStore(), HomePeriod::Month);

        expect($choice->offered($sa))->toBeFalse();

        $mixed = Dx::mixed();
        Fx::actAsStaff(Fx::staffWith([SalesPermissions::ORDER_VIEW], ['sa', 'eg']));

        expect($choice->offered($sa))->toBeTrue()
            ->and($choice->offered(HomeScope::store(StoreId::fromString(Fx::storeId('eg')), HomePeriod::Month)))->toBeFalse();

        $later = CarbonImmutable::parse(TestCase::FROZEN_AT)->addMinutes(30);
        CarbonImmutable::setTestNow($later);
        $orders = static fn (HomeMoney $money): int => (int) (app(OrdersFigureCard::class)->data(HomeScope::store(dealershipMoneyStore(), HomePeriod::Month, null, $money))?->metrics[0]->lines[0]->value->value ?? -1);

        expect([$orders(HomeMoney::All), $orders(HomeMoney::Site), $orders(HomeMoney::Dealerships)])->toBe([2, 1, 1])
            ->and(app(SalesFigureCard::class)->data($sa)?->byMoney)->toBeTrue()
            ->and($mixed['partner'])->not->toBe('');
    });
});

describe('the Revenue Excel (§3.8 #4)', function () {
    it('keeps Money received the store\'s own and puts the dealerships\' money on its own sheet', function () {
        $mixed = Dx::mixed();
        dealershipMoneyStaff();
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($mixed['site']['order']));
        app(RecordPaymentHandler::class)->handle(new RecordPayment($mixed['site']['order'], 'BANK_TRANSFER', 'T-1', null, DEALERSHIP_MONEY_DAY, (string) Str::uuid()));
        dealershipMoneyPaid($mixed['dealership']['order']);
        app(RefundThroughDealershipHandler::class)->handle(new RefundThroughDealership($mixed['dealership']['order'], '5.00', DEALERSHIP_MONEY_DAY, null, (string) Str::uuid()));
        Fx::actAsStaff(Fx::staff(superAdmin: true));
        $preview = Rx::preview('revenue', Fx::storeId('sa'), DEALERSHIP_MONEY_DAY, DEALERSHIP_MONEY_DAY);
        $way = static fn (array $row): array => [$row[1], $row[3], $row[4], $row[5], $row[6], $row[7]];
        $site = number_format((int) dealershipMoneyRow($mixed['site']['order'])->paid_minor / 100, 2, '.', '');
        $dealership = number_format((int) dealershipMoneyRow($mixed['dealership']['order'])->paid_minor / 100, 2, '.', '');

        expect(array_map(static fn ($sheet): string => $sheet->name, $preview->report->sheets))->toBe(['Revenue', 'Money received', 'Waiting refunds', 'By category', 'Paid to dealerships'])
            ->and(array_map($way, Rx::rows($preview, 1)))->toBe([
                [DEALERSHIP_MONEY_DAY, 'Bank transfer', 1, $site, 0, '0.00'],
                [null, 'Bank transfer', 1, $site, 0, '0.00'],
            ])
            ->and(array_map($way, Rx::rows($preview, 4)))->toBe([
                [DEALERSHIP_MONEY_DAY, 'Through a dealership (not received by the store)', 1, $dealership, 1, '5.00'],
                [null, 'Through a dealership (not received by the store)', 1, $dealership, 1, '5.00'],
            ]);
    });
});

describe('the daily report (§3.8 #4, P16)', function () {
    it('shows the dealerships\' money on its own line, the store\'s money received without it; a carriers store as it was', function () {
        $mixed = Dx::mixed();
        dealershipMoneyStaff();
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($mixed['site']['order']));
        app(RecordPaymentHandler::class)->handle(new RecordPayment($mixed['site']['order'], 'BANK_TRANSFER', 'T-1', null, DEALERSHIP_MONEY_DAY, (string) Str::uuid()));
        dealershipMoneyPaid($mixed['dealership']['order']);
        $until = CarbonImmutable::parse(TestCase::FROZEN_AT)->addMinutes(30);
        $platform = app(PlatformApi::class);
        $sa = $platform->store(dealershipMoneyStore()) ?? throw new LogicException('No store.');
        $eg = $platform->store(StoreId::fromString(Fx::storeId('eg'))) ?? throw new LogicException('No store.');
        $reader = app(DailyReportReader::class);

        $section = $reader->store($sa, $until, null);
        $carriers = $reader->store($eg, $until, null);
        $dealership = dealershipMoneyRow($mixed['dealership']['order']);

        expect(array_map(static fn ($way): array => [$way->way, $way->amount->minorUnits], $section->money->payments))->toBe([['BANK_TRANSFER', (int) dealershipMoneyRow($mixed['site']['order'])->paid_minor]])
            ->and($section->dealerships?->orders)->toBe(1)
            ->and($section->dealerships?->revenue->minorUnits)->toBe((int) $dealership->goods_total_minor)
            ->and($section->dealerships?->paidTo->minorUnits)->toBe((int) $dealership->paid_minor)
            ->and($section->dealerships?->refundsThrough->minorUnits)->toBe(0)
            // Every other figure reads every order, as always.
            ->and($section->today->orders)->toBe(2)
            ->and($carriers->dealerships)->toBeNull();
    });
});
