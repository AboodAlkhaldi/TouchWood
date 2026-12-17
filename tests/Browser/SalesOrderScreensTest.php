<?php

declare(strict_types=1);

use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\DB;
use Modules\Sales\Application\Command\ApproveOrder\ApproveOrder;
use Modules\Sales\Application\Command\ApproveOrder\ApproveOrderHandler;
use Modules\Sales\Application\Command\MarkDelivered\MarkDelivered;
use Modules\Sales\Application\Command\MarkDelivered\MarkDeliveredHandler;
use Modules\Sales\Application\Command\RequestReturn\RequestReturn;
use Modules\Sales\Application\Command\RequestReturn\RequestReturnHandler;
use Modules\Sales\Application\Command\ShipOrder\ShipOrder;
use Modules\Sales\Application\Command\ShipOrder\ShipOrderHandler;
use Modules\Sales\Application\SalesPermissions;
use Shared\Application\ActorContext;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;
use Tests\Modules\Catalog\Support\CatalogProducts;
use Tests\Modules\Sales\Support\CheckoutFixtures as Cx;

use function Pest\Laravel\seed;

/*
| Sales's order screens in a real browser (sales.md §4.1 P1–P3). The feature tests beside these prove what the
| pages are handed and what each change does; these prove a person can use them: an order approved, paid in
| full, shipped and delivered from its page; a return accepted, received and completed, its refund recorded; the
| lists, an order, its packing slip and a return at a phone's width with nothing scrolling sideways.
|
| Deliberately no RefreshDatabase, as the other browser tests: every row here is new, from the clock.
*/

// The browser suite keeps its data: the Saudi test region retired after each test, so later files may still
// type a Saudi region (CheckoutFixtures::unserve).
afterEach(fn () => Cx::unserve());

beforeEach(function () {
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
    CatalogProducts::numberFrom((int) substr((string) hrtime(true), -8));
});

/** An order placed in 'sa', then the real ActorContext given back for the browser's requests. */
function salesOrderScreensOrder(): string
{
    $previous = app()->getBindings()[ActorContext::class]['concrete'] ?? null;

    try {
        $ready = Cx::ready();

        return Cx::place(Cx::start($ready['address'])->id)->id;
    } finally {
        app()->scoped(ActorContext::class, $previous);
        app()->forgetScopedInstances();
    }
}

function salesOrderScreensPanel(): mixed
{
    $email = (string) DB::table('access.staff_users')->where('id', Fx::staff(superAdmin: true))->value('email');

    $page = visit('/admin/sign-in')
        ->type('#email', $email)
        ->type('#password', Fx::STAFF_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs('/admin/sign-in/code')
        ->type('input[autocomplete="one-time-code"]', RecordingSecurityMessages::installed()->lastCode())
        ->click('button[type="submit"]');

    expect(signedInToPanel($page))->toBeTrue();

    return $page;
}

function salesOrderScreensWide(mixed $page): string
{
    return (string) $page->script('document.documentElement.scrollWidth > document.documentElement.clientWidth ? String(document.documentElement.scrollWidth) : ""');
}

it('approves an order, records its whole payment, ships it and marks it delivered from its page', function () {
    $order = salesOrderScreensOrder();
    $page = salesOrderScreensPanel();

    $page->navigate("/admin/orders/{$order}", BROWSER_PAGE_LOAD)->click('[data-test="approve"]');
    expect(browserUntil($page, "document.body.innerText.includes('Order approved.')"))->toBeTrue();

    $page->click('[data-test="record-payment"]')
        ->assertPresent('[data-test="amount-owed"]')
        ->click('[data-test="confirm-payment"]');
    expect(browserUntil($page, "document.body.innerText.includes('Payment recorded.')"))->toBeTrue();

    $page->click('[data-test="ship"]')
        ->click('[data-test="confirm-ship"]');
    expect(browserUntil($page, "document.body.innerText.includes('Order shipped.')"))->toBeTrue();

    $page->click('[data-test="deliver"]');
    expect(browserUntil($page, "document.body.innerText.includes('Order marked delivered.')"))->toBeTrue()
        ->and(DB::table('sales.orders')->where('id', $order)->value('status'))->toBe('COMPLETED');
});

it('opens an order from anywhere on its row, and counts each underlined tab, at a computer\'s width and a phone\'s', function () {
    // Round 3 #11 and #12 (owner, 2026-11-10): tabs with counts; the whole row opens an order.
    $order = salesOrderScreensOrder();
    $number = (string) DB::table('sales.orders')->where('id', $order)->value('number');
    $page = salesOrderScreensPanel();

    $page->navigate('/admin/orders?tab=ALL&q='.urlencode($number), BROWSER_PAGE_LOAD)->assertPresent("[data-test=\"order-{$number}\"]");
    expect($page->script("document.querySelector('[data-test=\"order-tabs\"]').dataset.variant"))->toBe('default')
        ->and($page->script("document.querySelector('[data-test=\"count-ALL\"]').textContent"))->toBe('1')
        // Geist's label-12, smaller than the tab's name beside it.
        ->and($page->script("getComputedStyle(document.querySelector('[data-test=\"count-ALL\"]')).fontSize"))->toBe('12px');

    // The total, the cell before the row's menu (changes-2026-12.md §6: Download PDF), is no link of its own: the
    // number's link stretches over the row, so what a press on the total lands on is that link - and pressing it opens the order.
    $landsOn = "(() => { const box = document.querySelector('[data-test=\"order-{$number}\"] td:nth-last-child(2)').getBoundingClientRect(); return document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2)?.closest('a'); })()";
    expect($page->script("{$landsOn}?.getAttribute('href')"))->toBe("/admin/orders/{$order}", 'the row does not open the order');
    // The placed time sits above that link, so hovering it still opens its card with the full moment.
    $page->hover("[data-test=\"placed-{$number}\"]");
    expect(browserUntil($page, "document.querySelector('[data-test=\"time-card\"]') !== null"))->toBeTrue('the placed time\'s card does not open under the row\'s link');
    $page->script("{$landsOn}.click()");
    expect(browserUntil($page, "window.location.pathname === '/admin/orders/{$order}'"))->toBeTrue('the row does not open the order');

    // On a phone the tabs scroll inside their own bar, each with its count, and the page never sideways.
    $page->resize(375, 812);
    $page->navigate('/admin/orders', BROWSER_PAGE_LOAD)->assertPresent('[data-test="order-tabs"]');
    expect(browserSoon($page, "/^[0-9,]+$/.test(document.querySelector('[data-test=\"count-WAITING_APPROVAL\"]')?.textContent ?? '')"))->toBeTrue()
        ->and($page->script("(() => { const bar = document.querySelector('[data-test=\"order-tabs\"]').getBoundingClientRect(); return bar.left >= 0 && bar.right <= window.innerWidth; })()"))->toBeTrue('the tabs are wider than the screen')
        ->and(salesOrderScreensWide($page))->toBe('', 'the orders list scrolls sideways');
    $page->assertNoJavaScriptErrors();
});

it('draws the list, an order and its packing slip at a phone\'s width with nothing scrolling sideways', function () {
    $order = salesOrderScreensOrder();
    $number = (string) DB::table('sales.orders')->where('id', $order)->value('number');
    $page = salesOrderScreensPanel();
    $page->resize(375, 812);

    $page->navigate('/admin/orders', BROWSER_PAGE_LOAD)->assertPresent("[data-test=\"order-card-{$number}\"]")->assertPresent('[data-test="order-search"]');
    expect(salesOrderScreensWide($page))->toBe('', 'the orders list scrolls sideways');

    foreach (["/admin/orders/{$order}", "/admin/orders/{$order}/print"] as $uri) {
        $page->navigate($uri, BROWSER_PAGE_LOAD)->assertSee($number);

        expect(salesOrderScreensWide($page))->toBe('', "{$uri} scrolls sideways");
    }
});

it('shows the terms the order was placed under, linking to that version\'s text, at a phone\'s width in both languages (S3.3, F16)', function () {
    $order = salesOrderScreensOrder();
    $row = DB::table('sales.orders')->where('id', $order)->first(['terms_version', 'terms_accepted_at']);
    $page = salesOrderScreensPanel();
    $page->resize(375, 812);

    $page->navigate("/admin/orders/{$order}", BROWSER_PAGE_LOAD)->assertPresent('[data-test="order-terms"]');
    expect((int) $row?->terms_version)->toBeGreaterThanOrEqual(1)
        ->and($page->script("document.querySelector('[data-test=\"order-terms\"]').textContent"))->toStartWith("Terms v{$row?->terms_version}, accepted ")
        ->and($page->script("document.querySelector('[data-test=\"order-terms\"]').target"))->toBe('_blank')
        ->and($page->script("document.querySelector('[data-test=\"order-terms\"]').getAttribute('href')"))->toContain('/sa/en/policies/')
        ->and($page->script("document.querySelector('[data-test=\"order-terms\"]').getAttribute('href')"))->toContain("?version={$row?->terms_version}&policy=")
        ->and(salesOrderScreensWide($page))->toBe('', 'the order with its terms scrolls sideways');

    // In Arabic, a reader of the store's orders: the line in its words, Latin digits, the Arabic page.
    $staffId = Fx::staffWith([SalesPermissions::ORDER_VIEW], ['sa']);
    DB::table('access.staff_users')->where('id', $staffId)->update(['locale' => 'ar']);
    $arabic = visit('/admin/sign-in')
        ->type('#email', (string) DB::table('access.staff_users')->where('id', $staffId)->value('email'))
        ->type('#password', Fx::STAFF_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs('/admin/sign-in/code')
        ->type('input[autocomplete="one-time-code"]', RecordingSecurityMessages::installed()->lastCode())
        ->click('button[type="submit"]');
    expect(signedInToPanel($arabic))->toBeTrue();
    $arabic->resize(375, 812);

    $arabic->navigate("/admin/orders/{$order}", BROWSER_PAGE_LOAD)->assertPresent('[data-test="order-terms"]');
    expect($arabic->script("document.querySelector('[data-test=\"order-terms\"]').textContent"))->toStartWith("الشروط والأحكام، الإصدار {$row?->terms_version}، تمت الموافقة عليها ")
        ->and((bool) $arabic->script("/[\u0660-\u0669]/.test(document.querySelector('[data-test=\"order-terms\"]').textContent)"))->toBeFalse()
        ->and($arabic->script("decodeURIComponent(document.querySelector('[data-test=\"order-terms\"]').getAttribute('href'))"))->toContain('/sa/ar/policies/')
        ->and(salesOrderScreensWide($arabic))->toBe('', 'the Arabic order with its terms scrolls sideways');
});

it('accepts, receives and completes a return, records its refund, and draws it at a phone\'s width', function () {
    $previous = app()->getBindings()[ActorContext::class]['concrete'] ?? null;

    try {
        $ready = Cx::ready();
        $order = Cx::place(Cx::start($ready['address'])->id)->id;
        Fx::actAsStaff(Fx::staffWith([SalesPermissions::ORDER_APPROVE, SalesPermissions::ORDER_FULFIL], ['sa']));
        app(ApproveOrderHandler::class)->handle(new ApproveOrder($order));
        DB::table('sales.orders')->where('id', $order)->update(['paid_minor' => DB::raw('due_minor')]);
        app(ShipOrderHandler::class)->handle(new ShipOrder($order, otherCarrier: 'SMSA', trackingNumber: null));
        app(MarkDeliveredHandler::class)->handle(new MarkDelivered($order));
        Fx::actAsCustomer($ready['customer']);
        $line = (string) DB::table('sales.order_lines')->where('order_id', $order)->where('is_gift', false)->value('id');
        $return = app(RequestReturnHandler::class)->handle(new RequestReturn($order, 'DAMAGED', null, [['orderLineId' => $line, 'quantity' => 1]]));
    } finally {
        app()->scoped(ActorContext::class, $previous);
        app()->forgetScopedInstances();
    }

    $page = salesOrderScreensPanel();
    $page->resize(375, 812);
    $page->navigate("/admin/returns/{$return}", BROWSER_PAGE_LOAD)->click('[data-test="accept"]');
    expect(browserUntil($page, "document.body.innerText.includes('Return accepted.')"))->toBeTrue();
    $page->click('[data-test="receive"]')->click('[data-test="confirm-receive"]');
    expect(browserUntil($page, "document.body.innerText.includes('Return marked received.')"))->toBeTrue();
    $page->click('[data-test="complete"]')->click('[data-test="confirm-complete"]');
    expect(browserUntil($page, "document.body.innerText.includes('Record the refund.')"))->toBeTrue()
        ->and(salesOrderScreensWide($page))->toBe('', 'a return scrolls sideways');
    $page->click('[data-test="record-refund"]')->click('[data-test="confirm-refund"]');
    expect(browserUntil($page, "document.body.innerText.includes('Refund recorded.')"))->toBeTrue();

    $page->navigate('/admin/returns?tab=COMPLETED', BROWSER_PAGE_LOAD)->assertPresent("[data-test=\"return-card-{$return}\"]");
    expect(salesOrderScreensWide($page))->toBe('', 'the returns list scrolls sideways');
});

it('edits an order from its page: a piece more, Preview, a reason, Confirm, at a phone\'s width', function () {
    $order = salesOrderScreensOrder();
    $page = salesOrderScreensPanel();
    $page->resize(375, 812);

    $page->navigate("/admin/orders/{$order}/edit", BROWSER_PAGE_LOAD)->assertPresent('[data-test="edit-lines"]');
    expect(salesOrderScreensWide($page))->toBe('', 'the edit page scrolls sideways');

    $page->click('[data-test="edit-lines"] li:first-child [data-test="more"]')
        ->click('[data-test="preview-edit"]');
    expect(browserUntil($page, "document.querySelector('[data-test=\"preview-money\"]') !== null"))->toBeTrue();
    $page->type('#edit-reason', 'One more piece')
        ->click('[data-test="confirm-edit"]');
    expect(browserUntil($page, "document.body.innerText.includes('Order edited.')"))->toBeTrue()
        ->and(DB::table('sales.order_edits')->where('order_id', $order)->count())->toBe(1);
});
