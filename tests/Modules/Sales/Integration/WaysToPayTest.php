<?php

declare(strict_types=1);

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Modules\B2B\Public\Contracts\B2BApi;
use Modules\Payments\Application\Command\ChangeKeys\ChangeKeys;
use Modules\Payments\Application\Command\ChangeKeys\ChangeKeysHandler;
use Modules\Payments\Application\Command\SwitchGateway\SwitchGateway;
use Modules\Payments\Application\Command\SwitchGateway\SwitchGatewayHandler;
use Modules\Payments\Application\Gateway\KeyTester;
use Modules\Payments\Application\Settings\BankAccountSettings;
use Modules\Platform\Application\Command\AddPlace\AddPlace;
use Modules\Platform\Application\Command\AddPlace\AddPlaceHandler;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSetting;
use Modules\Platform\Application\Command\UpdateSetting\UpdateSettingHandler;
use Modules\Platform\Public\Enums\PlaceKind;
use Modules\Sales\Application\Command\FollowCheckoutPayment\FollowCheckoutPayment;
use Modules\Sales\Application\Command\FollowCheckoutPayment\FollowCheckoutPaymentHandler;
use Modules\Sales\Application\Command\OpenCheckoutPayment\OpenCheckoutPayment;
use Modules\Sales\Application\Command\OpenCheckoutPayment\OpenCheckoutPaymentHandler;
use Modules\Sales\Application\Command\PayOnline\PayOnline;
use Modules\Sales\Application\Command\PayOnline\PayOnlineHandler;
use Modules\Sales\Application\Command\SetCartCoupon\SetCartCoupon;
use Modules\Sales\Application\Command\SetCartCoupon\SetCartCouponHandler;
use Modules\Sales\Application\Command\StartCheckout\StartCheckout;
use Modules\Sales\Application\Command\StartCheckout\StartCheckoutHandler;
use Modules\Sales\Application\Command\UploadTransferDocument\UploadTransferDocument;
use Modules\Sales\Application\Command\UploadTransferDocument\UploadTransferDocumentHandler;
use Modules\Sales\Application\Order\TransferOverdueCheck;
use Modules\Sales\Domain\Exception\TooManyFiles;
use Modules\Sales\Domain\Exception\WayToPayNotOffered;
use Modules\Sales\Presentation\Http\Resource\CheckoutPages;
use Modules\Sales\Public\Enums\WayToPay;
use Modules\Sales\Public\Events\TransferOverdue;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\B2B\Support\B2BFixtures as Bx;
use Tests\Modules\Payments\Support\FakeMyFatoorah;
use Tests\Modules\Promotions\Support\PromotionsFixtures as Pr;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;

use function Pest\Laravel\seed;

/*
| The ways to pay offered at checkout (changes-2026-12.md §1.2, owner 2026-12-17): the store's switches for the account
| type, each way only while it can work - Online with the gateway on, Bank transfer with the bank account filled in -
| Staff contact while its switch is on and by itself whenever nothing else is offered; the first offered picked first,
| for everyone. A company may pay online; an individual's transfer gets the receipts and the overdue alert. The
| switches themselves and who flips them: tests/Modules/Payments/Integration/WaysToPaySettingsTest.php.
|
| Every helper here is named after this file's subject: a Pest file's functions are global.
*/

uses(RefreshDatabase::class);

const WAYS_NOW = '2027-01-01T12:00:00Z';

beforeEach(function () {
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    Storage::fake('local', ['serve' => true]);
    Storage::fake('public');
    app()->instance(KeyTester::class, new class implements KeyTester
    {
        public function test(string $apiBase, #[SensitiveParameter] string $key, string $currencyCode): void {}
    });
    Sleep::fake();
    waysAt('+0 minutes');
    RateLimiter::clear('payments-checks');
});

afterEach(function () {
    CarbonImmutable::setTestNow();
    Carbon::setTestNow();
    File::deleteDirectory(Bx::uploads());
});

function waysAt(string $when): void
{
    $moment = CarbonImmutable::parse(WAYS_NOW)->modify($when);
    CarbonImmutable::setTestNow($moment);
    Carbon::setTestNow($moment);
}

/**
 * A customer ready to check out in the store: an individual, or a company approved there. Acting as the customer.
 *
 * @return array{customer: string, address: string, variants: list<string>, product: string}
 */
function waysReady(string $who = 'individual', string $storeCode = 'sa'): array
{
    if ($who === 'company') {
        $b2b = Mockery::mock(B2BApi::class);
        $b2b->shouldReceive('isApproved')->andReturn(true);
        app()->instance(B2BApi::class, $b2b);
    }

    return Cx::ready($who, $storeCode);
}

/** The store's three switches of one account type, as a Super Admin flips them. */
function waysSwitch(string $who, bool $online, bool $transfer, bool $staff, string $storeCode = 'sa'): void
{
    Cx::asSuperAdmin(function () use ($who, $online, $transfer, $staff, $storeCode): void {
        foreach (['online' => $online, 'transfer' => $transfer, 'staff' => $staff] as $way => $on) {
            app(UpdateSettingHandler::class)->handle(new UpdateSetting("payments.ways.{$who}.{$way}", $storeCode, $on));
        }
    });
}

/** The store's gateway set up and switched on, live. */
function waysGateway(string $storeCode = 'sa'): FakeMyFatoorah
{
    $fake = FakeMyFatoorah::install();
    Cx::asSuperAdmin(function () use ($storeCode): void {
        app(ChangeKeysHandler::class)->handle(new ChangeKeys(Fx::storeId($storeCode), 'LIVE', 'sk_key_ABC123', 'whsec_secret_1', '2030-12-31'));
        app(SwitchGatewayHandler::class)->handle(new SwitchGateway(Fx::storeId($storeCode), true));
    });

    return $fake;
}

/** The store's bank account filled in. */
function waysBank(string $storeCode = 'sa'): void
{
    Cx::asSuperAdmin(function () use ($storeCode): void {
        app(UpdateSettingHandler::class)->handle(new UpdateSetting(BankAccountSettings::IBAN, $storeCode, 'GB82 WEST 1234 5698 7654 32'));
        app(UpdateSettingHandler::class)->handle(new UpdateSetting(BankAccountSettings::BANK, $storeCode, 'Al Noor Bank'));
        app(UpdateSettingHandler::class)->handle(new UpdateSetting(BankAccountSettings::HOLDER, $storeCode, 'TouchWood Trading'));
    });
}

/** @return list<WayToPay> the ways the quote offers, no way asked: checkout's own first call */
function waysOffered(string $address, string $storeCode = 'sa'): array
{
    return app(StartCheckoutHandler::class)->handle(new StartCheckout(Fx::storeId($storeCode), $address, false, null, null))->waysToPay;
}

/**
 * The checkout page as the customer opens it: what it offers and what it picks.
 *
 * @return array{list<string>, ?string}
 */
function waysPage(?string $way = null): array
{
    $page = app(CheckoutPages::class)->checkout(Fx::storeId('sa'), 'en', null, false, null, $way, app(StartCheckoutHandler::class));

    return [$page->ways, $page->way];
}

function waysUpload(string $order): string
{
    return app(UploadTransferDocumentHandler::class)->handle(new UploadTransferDocument($order, Bx::pdf(), 'transfer.pdf'));
}

describe('the switches decide the ways (§1.2)', function () {
    it('keeps the starting values: individuals Online and Staff contact, companies Bank transfer and Staff contact (P2)', function (string $who, array $ways) {
        ['address' => $address] = waysReady($who);
        waysGateway();
        waysBank();

        expect(Cx::start($address, $ways[0]->value)->waysToPay)->toBe($ways);
    })->with([
        'an individual' => ['individual', [WayToPay::Online, WayToPay::StaffContact]],
        'a company' => ['company', [WayToPay::BankTransfer, WayToPay::StaffContact]],
    ]);

    it('offers each way alone when only its switch is on, per account type', function (string $who, array $switches, WayToPay $way) {
        ['address' => $address] = waysReady($who);
        waysGateway();
        waysBank();
        waysSwitch($who, ...$switches);

        expect(Cx::start($address, $way->value)->waysToPay)->toBe([$way]);
    })->with([
        'an individual, Online' => ['individual', [true, false, false], WayToPay::Online],
        'an individual, Bank transfer' => ['individual', [false, true, false], WayToPay::BankTransfer],
        'an individual, Staff contact' => ['individual', [false, false, true], WayToPay::StaffContact],
        'a company, Online' => ['company', [true, false, false], WayToPay::Online],
        'a company, Bank transfer' => ['company', [false, true, false], WayToPay::BankTransfer],
        'a company, Staff contact' => ['company', [false, false, true], WayToPay::StaffContact],
    ]);

    it('leaves out a way switched on that cannot work, and refuses it if asked', function (string $who, string $way) {
        // No gateway and no bank account.
        ['address' => $address] = waysReady($who);
        waysSwitch($who, true, true, true);

        expect(waysOffered($address))->toBe([WayToPay::StaffContact])
            ->and(fn () => Cx::start($address, $way))->toThrow(WayToPayNotOffered::class);
    })->with([
        'an individual, Online with the gateway off' => ['individual', 'ONLINE'],
        'an individual, Bank transfer with no account' => ['individual', 'BANK_TRANSFER'],
        'a company, Online with the gateway off' => ['company', 'ONLINE'],
        'a company, Bank transfer with no account' => ['company', 'BANK_TRANSFER'],
    ]);

    it('offers Staff contact by itself when nothing else can be offered (Q3 (c))', function (string $who, bool $canWork) {
        ['address' => $address] = waysReady($who);

        if ($canWork) {
            waysGateway();
            waysBank();
            // Every switch off.
            waysSwitch($who, false, false, false);
        } else {
            // Online and Bank transfer on, but neither can work; Staff contact off.
            waysSwitch($who, true, true, false);
        }

        expect(waysOffered($address))->toBe([WayToPay::StaffContact]);
    })->with([
        'an individual, all off' => ['individual', true],
        'a company, all off' => ['company', true],
        'an individual, on but unable' => ['individual', false],
        'a company, on but unable' => ['company', false],
    ]);

    it('offers Staff contact alone while the delivery fee is to be set, whatever the switches (§9.5 #2)', function (string $who) {
        ['address' => $address] = waysReady($who);
        waysGateway();
        waysBank();
        waysSwitch($who, true, true, false);
        // The address moved to a region no carrier serves: the fee is to be set.
        $region = Cx::asSuperAdmin(static fn (): string => app(AddPlaceHandler::class)->handle(new AddPlace('SA', PlaceKind::Region->value, null, 'منطقة أخرى', 'Other Region')));
        DB::table('access.addresses')->where('id', $address)->update(['region_id' => $region]);

        $quote = app(StartCheckoutHandler::class)->handle(new StartCheckout(Fx::storeId('sa'), $address, false, null, null));

        expect($quote->shipping->pending())->toBeTrue()
            ->and($quote->waysToPay)->toBe([WayToPay::StaffContact])
            ->and($quote->wayToPay)->toBe(WayToPay::StaffContact)
            ->and(Cx::place($quote->id)->id)->toBeString();
    })->with(['an individual' => ['individual'], 'a company' => ['company']]);

    it('offers Staff contact alone with nothing to pay and only Online on, and places it', function () {
        ['address' => $address] = waysReady();
        waysGateway();
        waysSwitch('individual', true, false, false);
        Pr::ceiling(100);
        Pr::coupon('ALL-OFF', with: ['percent' => 100]);
        app(SetCartCouponHandler::class)->handle(new SetCartCoupon(Fx::storeId('sa'), 'ALL-OFF'));

        $quote = app(StartCheckoutHandler::class)->handle(new StartCheckout(Fx::storeId('sa'), $address, false, null, null));

        expect($quote->totals->orderTotal->isZero())->toBeTrue()
            ->and($quote->waysToPay)->toBe([WayToPay::StaffContact])
            ->and(Cx::place($quote->id)->id)->toBeString();
    });

    it('keeps each store\'s own switches', function () {
        ['address' => $egypt, 'customer' => $egyptCustomer] = waysReady('individual', 'eg');
        ['address' => $saudi] = waysReady('individual', 'sa');
        waysBank('sa');
        waysBank('eg');
        waysSwitch('individual', false, true, false, 'sa');

        $saudiWays = waysOffered($saudi);
        Fx::actAsCustomer($egyptCustomer);

        // Egypt as it started: Online on but no gateway there, Transfer off, Staff contact on.
        expect($saudiWays)->toBe([WayToPay::BankTransfer])
            ->and(waysOffered($egypt, 'eg'))->toBe([WayToPay::StaffContact]);
    });
});

describe('checkout\'s first pick (§1.2 #4, Q4 (a), P1)', function () {
    it('picks the first offered, for everyone', function (string $who, ?array $switches, bool $gateway, array $expected) {
        waysReady($who);
        waysBank();

        if ($gateway) {
            waysGateway();
        }

        if ($switches !== null) {
            waysSwitch($who, ...$switches);
        }

        expect(waysPage())->toBe($expected);
    })->with([
        'an individual: Online' => ['individual', null, true, [['ONLINE', 'STAFF_CONTACT'], 'ONLINE']],
        'an individual with no gateway: Staff contact' => ['individual', null, false, [['STAFF_CONTACT'], 'STAFF_CONTACT']],
        'a company: Bank transfer, no longer nothing (R2-14)' => ['company', null, true, [['BANK_TRANSFER', 'STAFF_CONTACT'], 'BANK_TRANSFER']],
        'a company with Online on: Online' => ['company', [true, true, true], true, [['ONLINE', 'BANK_TRANSFER', 'STAFF_CONTACT'], 'ONLINE']],
        'an individual with Transfer and Staff: Bank transfer' => ['individual', [false, true, true], true, [['BANK_TRANSFER', 'STAFF_CONTACT'], 'BANK_TRANSFER']],
    ]);

    it('keeps a way asked for while it is offered, and picks the first again when it is not', function () {
        waysReady('company');
        waysBank();

        expect(waysPage('STAFF_CONTACT'))->toBe([['BANK_TRANSFER', 'STAFF_CONTACT'], 'STAFF_CONTACT'])
            ->and(waysPage('ONLINE'))->toBe([['BANK_TRANSFER', 'STAFF_CONTACT'], 'BANK_TRANSFER']);
    });
});

describe('a company paying online (§1.2 #5)', function () {
    it('pays online through checkout while its switch is on, and is refused it while off', function () {
        ['address' => $address] = waysReady('company');
        $fake = waysGateway();

        expect(fn () => Cx::start($address, 'ONLINE'))->toThrow(WayToPayNotOffered::class);

        waysSwitch('company', true, true, true);
        $quote = Cx::start($address, 'ONLINE');
        $session = app(OpenCheckoutPaymentHandler::class)->handle(new OpenCheckoutPayment(Fx::storeId('sa'), $quote->id, 'en'))->sessionId;
        $paid = app(PayOnlineHandler::class)->handle(new PayOnline(Fx::storeId('sa'), $quote->id, $session, 'en', 'https://shop.example.test/return', true, Cx::shown()));
        $fake->paid($quote->totals->orderTotal->toDecimal(2));
        $view = app(FollowCheckoutPaymentHandler::class)->handle(new FollowCheckoutPayment($paid->tryId));

        $order = DB::table('sales.orders')->sole();
        expect($view->state)->toBe('PAID')
            ->and([$order->audience, $order->way_to_pay, (int) $order->paid_minor])->toBe(['COMPANY', 'ONLINE', $quote->totals->orderTotal->minorUnits])
            ->and(DB::table('sales.payments')->where('order_id', $order->id)->value('way'))->toBe('ONLINE');
    });
});

describe('an individual paying by bank transfer (§1.2 #7, Q6 (a))', function () {
    it('uploads up to three receipts and is told overdue after the store\'s hours, as a company is', function () {
        ['address' => $address] = waysReady();
        waysBank();
        waysSwitch('individual', false, true, true);
        $order = Cx::place(Cx::start($address, 'BANK_TRANSFER')->id)->id;

        $uploaded = [waysUpload($order), waysUpload($order), waysUpload($order)];

        expect(DB::table('sales.transfer_documents')->where('order_id', $order)->orderBy('position')->pluck('media_id')->all())->toBe($uploaded)
            ->and(fn () => waysUpload($order))->toThrow(TooManyFiles::class);

        waysAt('+71 hours');
        app(TransferOverdueCheck::class)->run();
        expect(DB::table('public.outbox_messages')->where('type', TransferOverdue::class)->count())->toBe(0);

        waysAt('+72 hours');
        app(TransferOverdueCheck::class)->run();
        $told = json_decode((string) DB::table('public.outbox_messages')->where('type', TransferOverdue::class)->value('payload'), true);
        expect(DB::table('public.outbox_messages')->where('type', TransferOverdue::class)->count())->toBe(1)
            ->and($told)->toMatchArray(['orderId' => $order, 'storeId' => Fx::storeId('sa')])
            ->and(DB::table('sales.orders')->where('id', $order)->value('audience'))->toBe('PUBLIC')
            ->and(DB::table('sales.orders')->where('id', $order)->value('overdue_told_at'))->not->toBeNull();
    });
});

it('keeps the way of an order already placed when its switch is turned off (§1.2 #9)', function () {
    ['address' => $address] = waysReady('company');
    waysBank();
    $order = Cx::place(Cx::start($address, 'BANK_TRANSFER')->id)->id;

    waysSwitch('company', false, false, true);

    expect(DB::table('sales.orders')->where('id', $order)->value('way_to_pay'))->toBe('BANK_TRANSFER')
        ->and(waysUpload($order))->toBeString();
});
