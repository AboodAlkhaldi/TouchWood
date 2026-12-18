<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Modules\Ops\Application\Alerts\DealershipEmailAlarm;
use Modules\Ops\Application\Alerts\EventMessage;
use Modules\Ops\Application\Alerts\EventSender;
use Modules\Ops\Application\Messages\EmailSender;
use Modules\Ops\Application\Messages\FailureKind;
use Modules\Ops\Application\Messages\OutgoingEmail;
use Modules\Ops\Application\Messages\ProviderFailed;
use Modules\Ops\Infrastructure\Listener\TellDealershipAboutOrder;
use Modules\Ops\Infrastructure\Queue\SendDealershipEmailJob;
use Modules\Ops\Public\Enums\MessageKind;
use Modules\Platform\Application\Command\AddPlace\AddPlace;
use Modules\Platform\Application\Command\AddPlace\AddPlaceHandler;
use Modules\Platform\Public\Enums\PlaceKind;
use Modules\Sales\Application\Command\ApproveOrder\ApproveOrder;
use Modules\Sales\Application\Command\ApproveOrder\ApproveOrderHandler;
use Modules\Sales\Application\Command\AssignDealership\AssignDealership;
use Modules\Sales\Application\Command\AssignDealership\AssignDealershipHandler;
use Modules\Sales\Application\Command\CancelOrder\CancelOrder;
use Modules\Sales\Application\Command\CancelOrder\CancelOrderHandler;
use Modules\Sales\Application\Command\EditOrder\EditOrder;
use Modules\Sales\Application\Command\EditOrder\EditOrderHandler;
use Modules\Sales\Application\Command\RejectOrder\RejectOrder;
use Modules\Sales\Application\Command\RejectOrder\RejectOrderHandler;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfRenderer;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfView;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Public\Contracts\OrderDocuments;
use Modules\Sales\Public\Events\OrderPlaced;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealership;
use Modules\Shipping\Application\Command\SaveDealership\SaveDealershipHandler;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryMode;
use Modules\Shipping\Application\Command\SetDeliveryMode\SetDeliveryModeHandler;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Outbox\OutboxRelay;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Ops\Support\CapturedEmails;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;

use function Pest\Laravel\seed;

/*
| The dealership's emails (ops.md §1.12, §1.6 S11, §5; changes-2026-12.md §3.5, picks P11, P12; owner 2026-12-17): the
| new order - the go-ahead - to each of the dealership's order emails in its own language with the order's PDF, at placing
| or when staff assign one; "Cancelled, do not deliver" to the one before a change, and on a rejection or a cancellation;
| the new lines on an edit; nothing for a carriers order or twice for one event; a failed email alerting the store's
| `sales.order.fulfil` holders; never a bell entry for the customer; and the PDF contract kept to the store named.
|
| Sales, Shipping, Access, Platform and Ops are real, through the outbox's relay; the queue is `sync`. The email provider
| keeps what it is given (CapturedEmails); the PDF renderer is a stand-in saying its language and number, but for one test.
| Every helper is named after this file's subject.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    CapturedEmails::install();
    app()->instance(OrderPdfRenderer::class, new class implements OrderPdfRenderer
    {
        public function render(OrderPdfView $order, string $locale): string
        {
            return "%PDF-stand-in {$locale} {$order->number}";
        }
    });
});

/** A partner of kind Dealership of the store; its id. */
function dealershipEmailsPartner(string $nameEn, string $code = 'sa'): string
{
    $id = strtolower((string) Str::ulid());
    $store = Fx::storeId($code);
    $now = now();

    DB::table('content.partners')->insert(['id' => $id, 'store_id' => $store, 'kind' => 'DEALERSHIP', 'status' => 'DRAFT', 'phones' => json_encode(['+966500000001']), 'created_at' => $now, 'updated_at' => $now]);
    DB::table('content.partner_translations')->insert([
        ['partner_id' => $id, 'locale' => 'ar', 'store_id' => $store, 'title' => "وكيل {$nameEn}", 'slug' => "ar-{$id}", 'body' => json_encode(['blocks' => []])],
        ['partner_id' => $id, 'locale' => 'en', 'store_id' => $store, 'title' => $nameEn, 'slug' => "en-{$id}", 'body' => json_encode(['blocks' => []])],
    ]);

    return $id;
}

/**
 * The partner's order side, switched on: its order emails, their language, the places it serves at the fee (null: "agreed").
 *
 * @param  list<string>  $emails
 * @param  list<string>  $places
 */
function dealershipEmailsSide(string $partner, array $emails, string $locale, array $places, ?int $fee = 25_00): void
{
    Cx::asSuperAdmin(function () use ($partner, $emails, $locale, $places, $fee): void {
        $version = (int) (DB::table('shipping.dealerships')->where('partner_id', $partner)->value('version') ?? 0);
        app(SaveDealershipHandler::class)->handle(new SaveDealership(Fx::storeId('sa'), $partner, $version, $emails, $locale, true, null, $places === [] ? [] : [['fee' => $fee, 'places' => $places]]));
    });
}

/**
 * A checkout ready in the 'sa' store turned to dealerships, the customer's address in a city of the test region with a pin.
 *
 * @return array{customer: string, address: string, variants: list<string>, region: string, city: string}
 */
function dealershipEmailsReady(bool $dealerships = true): array
{
    $ready = Cx::ready();
    $region = Cx::serve()['region'];
    $city = Cx::asSuperAdmin(fn (): string => app(AddPlaceHandler::class)->handle(new AddPlace('SA', PlaceKind::City->value, $region, 'مدينة البريد', 'Mail City')));
    DB::table('access.addresses')->where('id', $ready['address'])->update(['city_id' => $city, 'latitude' => 24.7136, 'longitude' => 46.6753]);

    if ($dealerships) {
        Cx::asSuperAdmin(fn () => app(SetDeliveryModeHandler::class)->handle(new SetDeliveryMode(Fx::storeId('sa'), 'DEALERSHIPS')));
    }

    Fx::actAsCustomer($ready['customer']);

    return [...$ready, 'region' => $region, 'city' => $city];
}

/**
 * The order placed from a fresh checkout, acting as its customer; the outbox's events then delivered.
 *
 * @param  array{customer: string, address: string}  $ready
 */
function dealershipEmailsPlace(array $ready): string
{
    Fx::actAsCustomer($ready['customer']);
    $order = Cx::place(Cx::start($ready['address'])->id)->id;
    dealershipEmailsRelay();

    return $order;
}

/**
 * The outbox delivered until nothing waits. The test clock stands still, so events written in one moment have one time, and
 * a run may hold one back behind another of its order that it takes after it: the next run takes it.
 */
function dealershipEmailsRelay(): void
{
    for ($run = 0; $run < 5 && DB::table('public.outbox_messages')->whereNull('dispatched_at')->exists(); $run++) {
        app(OutboxRelay::class)->run();
    }
}

/** Staff who follow the store's orders, acting. */
function dealershipEmailsStaff(): string
{
    $staff = Fx::staffWith([SalesPermissions::ORDER_VIEW, SalesPermissions::ORDER_APPROVE, SalesPermissions::ORDER_FULFIL, SalesPermissions::ORDER_EDIT, SalesPermissions::ORDER_CANCEL], ['sa']);
    Fx::actAsStaff($staff);

    return $staff;
}

/** @return list<OutgoingEmail> the emails kept that went to a dealership's address */
function dealershipEmailsSent(): array
{
    return array_values(array_filter(CapturedEmails::installed()->sent, static fn (OutgoingEmail $email): bool => str_ends_with($email->toEmail, '@dealer.example')));
}

/** @return list<string> "to subject", in the order sent */
function dealershipEmailsSubjects(): array
{
    return array_map(static fn (OutgoingEmail $email): string => $email->toEmail.' '.$email->subject, dealershipEmailsSent());
}

function dealershipEmailsNumber(string $order): string
{
    return (string) DB::table('sales.orders')->where('id', $order)->value('number');
}

describe('the new order, the go-ahead (§3.5 #1, #3)', function () {
    it('goes at placing to each of the dealership\'s order emails, in its language, with the order\'s PDF', function (string $locale, string $words) {
        $ready = dealershipEmailsReady();
        $dealer = dealershipEmailsPartner('City Motors');
        dealershipEmailsSide($dealer, ['one@dealer.example', 'two@dealer.example'], $locale, [$ready['city']]);

        $order = dealershipEmailsPlace($ready);
        $number = dealershipEmailsNumber($order);
        $sent = dealershipEmailsSent();

        expect(array_map(static fn (OutgoingEmail $email): string => $email->toEmail, $sent))->toBe(['one@dealer.example', 'two@dealer.example']);

        foreach ($sent as $email) {
            $row = DB::table('sales.orders')->where('id', $order)->first();

            expect($email->subject)->toContain($words)->toContain($number)
                ->and($email->attachments)->toHaveCount(1)
                ->and($email->attachments[0]->name)->toBe("order-{$number}.pdf")
                ->and($email->attachments[0]->content)->toBe("%PDF-stand-in {$locale} {$number}")
                ->and($email->text)->toContain((string) $row?->customer_name)
                ->and($email->text)->toContain((string) $row?->customer_phone)
                ->and($email->text)->toContain((string) $row?->customer_email)
                ->and($email->text)->toContain('King Fahd Road')
                ->and($email->text)->toContain('https://www.google.com/maps?q=24.7136,46.6753')
                ->and($email->text)->toContain($locale === 'en' ? 'Payment status: Not paid' : 'حالة الدفع: غير مدفوع')
                ->and($email->text)->toContain($locale === 'en' ? 'you, the dealership' : 'أنتم، الوكيل')
                ->and($email->html)->toContain($locale === 'en' ? 'dir="ltr"' : 'dir="rtl"')
                // Each line with its code, quantity and price of one; the total in the list.
                ->and($email->text)->toContain(' · 2 x 100.00 ');
        }

        $rows = DB::table('ops.sent_messages')->where('kind', 'dealership_new_order')->orderBy('to_address')->get();

        expect($rows->map(static fn (object $row): array => [$row->partner_id, $row->to_address, $row->customer_id, $row->staff_id, $row->store_id, $row->channel, $row->status])->all())->toBe([
            [$dealer, 'one@dealer.example', null, null, Fx::storeId('sa'), 'EMAIL', 'SENT'],
            [$dealer, 'two@dealer.example', null, null, Fx::storeId('sa'), 'EMAIL', 'SENT'],
        ]);
    })->with([
        'an Arabic dealership' => ['ar', 'طلب جديد للتوصيل'],
        'an English dealership' => ['en', 'New order'],
    ]);

    it('never shows in the customer\'s bell, and copies no one else', function () {
        $ready = dealershipEmailsReady();
        dealershipEmailsSide(dealershipEmailsPartner('City Motors'), ['one@dealer.example'], 'ar', [$ready['city']]);

        dealershipEmailsPlace($ready);

        expect(DB::table('ops.inbox_entries')->where('customer_id', $ready['customer'])->pluck('kind')->all())->toBe(['order_taken'])
            ->and(DB::table('ops.inbox_entries')->where('kind', 'like', 'dealership%')->count())->toBe(0)
            ->and(dealershipEmailsSubjects())->toHaveCount(1)
            ->and(DB::table('ops.sent_messages')->where('kind', 'like', 'dealership%')->whereNotNull('customer_id')->count())->toBe(0);
    });

    it('sends nothing for an order placed to be arranged, then the new order when staff assign a dealership', function () {
        $ready = dealershipEmailsReady();
        $dealer = dealershipEmailsPartner('Late Motors');
        // On, but serving no place: the customer's area is served by no one.
        dealershipEmailsSide($dealer, ['late@dealer.example'], 'en', []);

        $order = dealershipEmailsPlace($ready);

        expect(dealershipEmailsSent())->toBe([]);

        dealershipEmailsStaff();
        app(AssignDealershipHandler::class)->handle(new AssignDealership($order, $dealer));
        dealershipEmailsRelay();

        expect(dealershipEmailsSubjects())->toBe(['late@dealer.example New order '.dealershipEmailsNumber($order).' to deliver - Saudi Arabia'])
            ->and(dealershipEmailsSent()[0]->attachments)->toHaveCount(1);
    });

    it('tells the one before "do not deliver" and the new one the order when staff change the dealership', function () {
        $ready = dealershipEmailsReady();
        $first = dealershipEmailsPartner('First Motors');
        $second = dealershipEmailsPartner('Second Motors');
        dealershipEmailsSide($first, ['first@dealer.example'], 'en', [$ready['city']]);
        dealershipEmailsSide($second, ['second@dealer.example'], 'en', []);
        $order = dealershipEmailsPlace($ready);
        $number = dealershipEmailsNumber($order);

        dealershipEmailsStaff();
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($order));
        app(AssignDealershipHandler::class)->handle(new AssignDealership($order, $second));
        dealershipEmailsRelay();

        expect(dealershipEmailsSubjects())->toBe([
            "first@dealer.example New order {$number} to deliver - Saudi Arabia",
            "first@dealer.example Cancelled, do not deliver: order {$number} - Saudi Arabia",
            "second@dealer.example New order {$number} to deliver - Saudi Arabia",
        ]);
    });
});

describe('later emails (§3.5 #2)', function () {
    it('says "Cancelled, do not deliver" on a rejection or a cancellation', function (string $how) {
        $ready = dealershipEmailsReady();
        dealershipEmailsSide(dealershipEmailsPartner('City Motors'), ['one@dealer.example'], 'ar', [$ready['city']]);
        $order = dealershipEmailsPlace($ready);
        $number = dealershipEmailsNumber($order);

        dealershipEmailsStaff();
        $how === 'reject'
            ? app(RejectOrderHandler::class)->handle(new RejectOrder($order, 'Out of reach'))
            : app(CancelOrderHandler::class)->handle(new CancelOrder($order, 'Asked by phone'));
        dealershipEmailsRelay();

        $last = dealershipEmailsSent()[1] ?? null;

        expect(dealershipEmailsSent())->toHaveCount(2)
            ->and($last?->subject)->toBe("أُلغي، لا توصّلوه: الطلب {$number} - السعودية")
            ->and($last?->text)->toContain('لا توصّلوه')
            ->and($last?->attachments)->toBe([]);
    })->with(['rejected' => ['reject'], 'cancelled' => ['cancel']]);

    it('sends the new lines and total when staff edit the order', function () {
        $ready = dealershipEmailsReady();
        dealershipEmailsSide(dealershipEmailsPartner('City Motors'), ['one@dealer.example'], 'en', [$ready['city']]);
        $order = dealershipEmailsPlace($ready);

        dealershipEmailsStaff();
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($order));
        app(EditOrderHandler::class)->handle(new EditOrder($order, 'One less', [['variantId' => $ready['variants'][0], 'mode' => 'RETAIL', 'quantity' => 1], ['variantId' => $ready['variants'][1], 'mode' => 'RETAIL', 'quantity' => 1]]));
        dealershipEmailsRelay();

        $edited = dealershipEmailsSent()[1] ?? null;
        $total = number_format(((int) DB::table('sales.orders')->where('id', $order)->value('order_total_minor')) / 100, 2, '.', ',');

        expect(dealershipEmailsSent())->toHaveCount(2)
            ->and($edited?->subject)->toBe('Order '.dealershipEmailsNumber($order).' changed - Saudi Arabia')
            ->and($edited?->text)->toContain(' · 1 x 100.00 SAR per piece')
            ->and($edited?->text)->toContain("Total: {$total} SAR")
            ->and($edited?->text)->not->toContain(' · 2 x 100.00');
    });

    it('sends nothing for an order delivered by carriers', function () {
        $ready = dealershipEmailsReady(dealerships: false);
        dealershipEmailsSide(dealershipEmailsPartner('City Motors'), ['one@dealer.example'], 'ar', [$ready['city']]);

        $order = dealershipEmailsPlace($ready);
        dealershipEmailsStaff();
        app(CancelOrderHandler::class)->handle(new CancelOrder($order, 'Asked by phone'));
        dealershipEmailsRelay();

        expect(dealershipEmailsSent())->toBe([])
            ->and(DB::table('ops.sent_messages')->whereNotNull('partner_id')->count())->toBe(0);
    });

    it('sends nothing twice for an event delivered again', function () {
        $ready = dealershipEmailsReady();
        dealershipEmailsSide(dealershipEmailsPartner('City Motors'), ['one@dealer.example', 'two@dealer.example'], 'ar', [$ready['city']]);
        Fx::actAsCustomer($ready['customer']);
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        $event = new OrderPlaced((string) Str::uuid(), $order, Fx::storeId('sa'), $ready['customer'], CarbonImmutable::now());

        app(TellDealershipAboutOrder::class)->handle($event);
        app(TellDealershipAboutOrder::class)->handle($event);

        expect(dealershipEmailsSent())->toHaveCount(2)
            ->and(DB::table('ops.sent_messages')->where('kind', 'dealership_new_order')->count())->toBe(2);
    });
});

describe('a failed email (§3.5 #5, P12)', function () {
    it('alerts the store\'s staff holding the fulfil permission, once, with the order\'s page for those who may open it', function (string $refusal) {
        $ready = dealershipEmailsReady();
        $dealer = dealershipEmailsPartner('City Motors');
        dealershipEmailsSide($dealer, ['one@dealer.example', 'two@dealer.example'], 'en', [$ready['city']]);
        $follows = Fx::staffWith([SalesPermissions::ORDER_FULFIL, SalesPermissions::ORDER_VIEW], ['sa']);
        $fulfilOnly = Fx::staffWith([SalesPermissions::ORDER_FULFIL], ['sa']);
        $views = Fx::staffWith([SalesPermissions::ORDER_VIEW], ['sa']);
        $elsewhere = Fx::staffWith([SalesPermissions::ORDER_FULFIL, SalesPermissions::ORDER_VIEW], ['ae']);
        $queue = Queue::fake([SendDealershipEmailJob::class]);

        $order = dealershipEmailsPlace($ready);
        /** @var list<SendDealershipEmailJob> $jobs */
        $jobs = $queue->pushed(SendDealershipEmailJob::class)->all();
        app()->instance(EmailSender::class, new class($refusal) implements EmailSender
        {
            public function __construct(private string $refusal) {}

            public function send(OutgoingEmail $email): string
            {
                throw new ProviderFailed('Brevo refused it.', match ($this->refusal) {
                    'address' => FailureKind::OneAddress,
                    'key' => FailureKind::WaitsForPerson,
                    default => FailureKind::MayPass,
                });
            }
        });

        // Both addresses fail: each job runs, then the queue gives up on it.
        foreach ($jobs as $job) {
            expect(fn () => $job->handle(app(EventSender::class), app(DealershipEmailAlarm::class)))->toThrow(ProviderFailed::class);
            $job->failed();
        }

        $alerts = DB::table('ops.inbox_entries')->where('kind', 'dealership_email_failed')->get()->keyBy('staff_id');
        $number = dealershipEmailsNumber($order);
        $alert = static fn (string $staff): stdClass => $alerts->get($staff) ?? throw new LogicException("No alert for {$staff}.");

        expect($jobs)->toHaveCount(2)
            ->and(DB::table('ops.sent_messages')->where('kind', 'dealership_new_order')->pluck('status')->all())->toBe(['FAILED', 'FAILED'])
            ->and($alerts->has($follows))->toBeTrue()
            ->and($alerts->has($fulfilOnly))->toBeTrue()
            ->and($alerts->has($views))->toBeFalse()
            ->and($alerts->has($elsewhere))->toBeFalse()
            ->and(DB::table('ops.inbox_entries')->where('kind', 'dealership_email_failed')->where('staff_id', $follows)->count())->toBe(1)
            ->and($alert($follows)->title_en)->toBe("Dealership email failed: order {$number}")
            ->and($alert($follows)->line_en)->toContain('City Motors')
            ->and($alert($follows)->link)->toBe("/admin/orders/{$order}")
            ->and($alert($fulfilOnly)->link)->toBeNull()
            ->and($alert($follows)->store_id)->toBe(Fx::storeId('sa'));
    })->with([
        'one address refused at once, then the queue giving up' => ['address'],
        'a key refused at once, then the queue giving up' => ['key'],
        'Brevo away, after the retries' => ['away'],
    ]);

    it('alerts once when one of three addresses fails, and the others go', function () {
        $ready = dealershipEmailsReady();
        $dealer = dealershipEmailsPartner('City Motors');
        dealershipEmailsSide($dealer, ['one@dealer.example', 'two@dealer.example', 'three@dealer.example'], 'en', [$ready['city']]);
        $follows = Fx::staffWith([SalesPermissions::ORDER_FULFIL, SalesPermissions::ORDER_VIEW], ['sa']);
        $queue = Queue::fake([SendDealershipEmailJob::class]);

        dealershipEmailsPlace($ready);
        /** @var list<SendDealershipEmailJob> $jobs */
        $jobs = $queue->pushed(SendDealershipEmailJob::class)->all();
        $kept = CapturedEmails::installed();
        app()->instance(EmailSender::class, new class($kept) implements EmailSender
        {
            public function __construct(private CapturedEmails $kept) {}

            public function send(OutgoingEmail $email): string
            {
                return $email->toEmail === 'two@dealer.example' ? throw new ProviderFailed('Brevo away.') : $this->kept->send($email);
            }
        });

        foreach ($jobs as $job) {
            try {
                $job->handle(app(EventSender::class), app(DealershipEmailAlarm::class));
            } catch (ProviderFailed) {
                $job->failed();
            }
        }

        expect(DB::table('ops.sent_messages')->where('kind', 'dealership_new_order')->orderBy('to_address')->pluck('status', 'to_address')->all())
            ->toBe(['one@dealer.example' => 'SENT', 'three@dealer.example' => 'SENT', 'two@dealer.example' => 'FAILED'])
            ->and(DB::table('ops.inbox_entries')->where('kind', 'dealership_email_failed')->where('staff_id', $follows)->count())->toBe(1);
    });

    it('alerts when the PDF cannot be made, and sends nothing without it', function () {
        app()->instance(OrderDocuments::class, new class implements OrderDocuments
        {
            public function orderPdf(StoreId $store, string $orderId, string $locale): ?string
            {
                return null;
            }
        });
        $ready = dealershipEmailsReady();
        dealershipEmailsSide(dealershipEmailsPartner('City Motors'), ['one@dealer.example', 'two@dealer.example'], 'en', [$ready['city']]);
        $follows = Fx::staffWith([SalesPermissions::ORDER_FULFIL], ['sa']);

        dealershipEmailsPlace($ready);

        expect(dealershipEmailsSent())->toBe([])
            ->and(DB::table('ops.sent_messages')->where('kind', 'dealership_new_order')->pluck('status')->all())->toBe(['FAILED', 'FAILED'])
            ->and(DB::table('ops.inbox_entries')->where('kind', 'dealership_email_failed')->where('staff_id', $follows)->count())->toBe(1);
    });

    it('alerts instead of a "do not deliver" to a dealership gone from Shipping', function () {
        $ready = dealershipEmailsReady();
        $dealer = dealershipEmailsPartner('City Motors');
        dealershipEmailsSide($dealer, ['one@dealer.example'], 'en', [$ready['city']]);
        $order = dealershipEmailsPlace($ready);
        $follows = dealershipEmailsStaff();
        DB::table('shipping.dealerships')->where('partner_id', $dealer)->delete();

        app(CancelOrderHandler::class)->handle(new CancelOrder($order, 'Asked by phone'));
        dealershipEmailsRelay();
        $alert = DB::table('ops.inbox_entries')->where('kind', 'dealership_email_failed')->where('staff_id', $follows)->first();

        expect(dealershipEmailsSubjects())->toBe(['one@dealer.example New order '.dealershipEmailsNumber($order).' to deliver - Saudi Arabia'])
            ->and($alert?->line_en)->toContain('City Motors');
    });

    it('never silences the alert for a message that names no event: its fallback key makes it once', function () {
        $ready = dealershipEmailsReady();
        $dealer = dealershipEmailsPartner('City Motors');
        dealershipEmailsSide($dealer, ['one@dealer.example'], 'en', [$ready['city']]);
        $order = dealershipEmailsPlace($ready);
        $follows = Fx::staffWith([SalesPermissions::ORDER_FULFIL], ['sa']);
        $message = new EventMessage(MessageKind::DealershipNewOrder, Fx::storeId('sa'), ['orderId' => $order, 'partnerId' => $dealer, 'eventId' => 'not-a-uuid']);

        app(DealershipEmailAlarm::class)->alert($message, 'sent:first');
        app(DealershipEmailAlarm::class)->alert($message, 'sent:first');
        app(DealershipEmailAlarm::class)->alert($message, 'sent:second');

        expect(DB::table('ops.inbox_entries')->where('kind', 'dealership_email_failed')->where('staff_id', $follows)->count())->toBe(2);
    });
});

describe('the go-ahead once per order and dealership (§1.12)', function () {
    it('tells the new dealership once when staff change it before the placing\'s event is handled', function () {
        $ready = dealershipEmailsReady();
        $first = dealershipEmailsPartner('First Motors');
        $second = dealershipEmailsPartner('Second Motors');
        dealershipEmailsSide($first, ['first@dealer.example'], 'en', [$ready['city']]);
        dealershipEmailsSide($second, ['second@dealer.example'], 'en', []);
        Fx::actAsCustomer($ready['customer']);
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        $number = dealershipEmailsNumber($order);

        dealershipEmailsStaff();
        app(AssignDealershipHandler::class)->handle(new AssignDealership($order, $second));
        dealershipEmailsRelay();

        expect(dealershipEmailsSubjects())->toBe([
            "second@dealer.example New order {$number} to deliver - Saudi Arabia",
            "first@dealer.example Cancelled, do not deliver: order {$number} - Saudi Arabia",
        ]);
    });

    it('tells a dealership again when the order comes back to it: A, then B, then A', function () {
        $ready = dealershipEmailsReady();
        $first = dealershipEmailsPartner('First Motors');
        $second = dealershipEmailsPartner('Second Motors');
        dealershipEmailsSide($first, ['first@dealer.example'], 'en', [$ready['city']]);
        dealershipEmailsSide($second, ['second@dealer.example'], 'en', []);
        $order = dealershipEmailsPlace($ready);
        $number = dealershipEmailsNumber($order);

        dealershipEmailsStaff();
        app(AssignDealershipHandler::class)->handle(new AssignDealership($order, $second));
        dealershipEmailsRelay();
        app(AssignDealershipHandler::class)->handle(new AssignDealership($order, $first));
        dealershipEmailsRelay();

        expect(dealershipEmailsSubjects())->toBe([
            "first@dealer.example New order {$number} to deliver - Saudi Arabia",
            "first@dealer.example Cancelled, do not deliver: order {$number} - Saudi Arabia",
            "second@dealer.example New order {$number} to deliver - Saudi Arabia",
            "second@dealer.example Cancelled, do not deliver: order {$number} - Saudi Arabia",
            "first@dealer.example New order {$number} to deliver - Saudi Arabia",
        ]);
    });
});

describe('the PDF contract (sales.md §2.6)', function () {
    it('draws the order of the store named, refuses another store\'s, and answers null for none', function () {
        app()->forgetInstance(OrderPdfRenderer::class);
        $ready = dealershipEmailsReady();
        dealershipEmailsSide(dealershipEmailsPartner('City Motors'), ['one@dealer.example'], 'en', [$ready['city']]);
        Fx::actAsCustomer($ready['customer']);
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        $documents = app(OrderDocuments::class);

        expect(substr((string) $documents->orderPdf(StoreId::fromString(Fx::storeId('sa')), $order, 'en'), 0, 5))->toBe('%PDF-')
            ->and($documents->orderPdf(StoreId::fromString(Fx::storeId('sa')), strtolower((string) Str::ulid()), 'en'))->toBeNull()
            ->and(fn () => $documents->orderPdf(StoreId::fromString(Fx::storeId('ae')), $order, 'en'))->toThrow(InvalidArgumentException::class);
    });
});
