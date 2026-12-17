<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Modules\Access\Domain\ValueObject\RoleLevel;
use Modules\Content\Application\ContentPermissions;
use Modules\Platform\Application\Command\AddAddressCountry\AddAddressCountry;
use Modules\Platform\Application\Command\AddAddressCountry\AddAddressCountryHandler;
use Modules\Platform\Application\Command\AddPlace\AddPlace;
use Modules\Platform\Application\Command\AddPlace\AddPlaceHandler;
use Modules\Platform\Public\Enums\PlaceKind;
use Modules\Sales\Application\SalesPermissions;
use Modules\Shipping\Application\ShippingPermissions as P;
use Symfony\Component\HttpFoundation\Response;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\AdminBrowser;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;

use function Pest\Laravel\seed;

/*
| The Dealerships screens (changes-2026-12.md §3.2 #3, §3.3, §3.6; P8, P9): the menu entry beside Carriers, the list with
| the store's mode and staff-contact switch (a Super Admin's alone), the note and button each page shows for the other
| mode, a dealership's Orders tab and its Save, the area picker, the "Orders" tab on a dealership's Content page, and the
| queries each page asks, warm. The use cases have their own tests (Integration/DealershipsTest). Every helper is named
| after this file's subject (a Pest file's functions are global).
*/

// Measured on 2026-12-17, warm, as a Super Admin: 40 for the list and 45 for a dealership's Orders tab. The list's own reads
// are three (the mode, the order sides with their area counts, Content's dealerships); the tab's are its partner, its order
// side and its areas, the places and the places above them, the mode, and the store's countries with their names. The rest
// is the panel's frame (the session, the menu and its counts, the bell), as on every page. Neither grows with the
// dealerships or their areas. The tab's Money block (changes-2026-12.md §3.8 #1, 2026-12-17) adds Sales' read of the
// dealership's money: one query with nothing in the days (46 measured), two with something - 47 at most.
const DEALERSHIPS_SCREEN_LIST_QUERIES = 40;
const DEALERSHIPS_SCREEN_PAGE_QUERIES = 47;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['session.driver' => 'database', 'session.lottery' => [0, 100]]);
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
    Storage::fake('local', ['serve' => true]);
    Storage::fake('public');
    Queue::fake();
});

function dealershipsScreenSignIn(string $staffId): AdminBrowser
{
    $browser = new AdminBrowser('10.9.3.'.random_int(20, 250));

    $browser->post('/admin/sign-in', [
        'email' => (string) DB::table('access.staff_users')->where('id', $staffId)->value('email'),
        'password' => Fx::STAFF_PASSWORD,
    ])->assertRedirect('/admin/sign-in/code');

    $browser->post('/admin/sign-in/code', ['code' => RecordingSecurityMessages::installed()->lastCode()])->assertRedirect('/admin');

    return $browser;
}

function dealershipsScreenSuper(): AdminBrowser
{
    return dealershipsScreenSignIn(Fx::staff(superAdmin: true));
}

/** A partner of the store, as Content's editor leaves a draft; its id. */
function dealershipsScreenPartner(string $nameEn, string $kind = 'DEALERSHIP', string $code = 'eg'): string
{
    $id = strtolower((string) Str::ulid());
    $store = Fx::storeId($code);
    $now = now();

    DB::table('content.partners')->insert(['id' => $id, 'store_id' => $store, 'kind' => $kind, 'status' => 'DRAFT', 'phones' => json_encode(['+201001234567']), 'created_at' => $now, 'updated_at' => $now]);
    DB::table('content.partner_translations')->insert([
        ['partner_id' => $id, 'locale' => 'ar', 'store_id' => $store, 'title' => "وكيل {$nameEn}", 'slug' => "ar-{$id}", 'body' => json_encode(['blocks' => []])],
        ['partner_id' => $id, 'locale' => 'en', 'store_id' => $store, 'title' => $nameEn, 'slug' => "en-{$id}", 'body' => json_encode(['blocks' => []])],
    ]);

    return $id;
}

/** @return array<string, string> Cairo (Nasr City, Maadi) and Giza (Dokki) */
function dealershipsScreenPlaces(): array
{
    if (! DB::table('platform.address_countries')->where('country_code', 'EG')->exists()) {
        Fx::asSystem(fn () => app(AddAddressCountryHandler::class)->handle(new AddAddressCountry('EG')));
    }

    $add = fn (string $kind, ?string $parent, string $name): string => Fx::asSystem(fn () => app(AddPlaceHandler::class)->handle(new AddPlace('EG', $kind, $parent, $name.' ع', $name)));
    $cairo = $add(PlaceKind::Region->value, null, 'Cairo');
    $giza = $add(PlaceKind::Region->value, null, 'Giza');

    return [
        'Cairo' => $cairo,
        'Nasr City' => $add(PlaceKind::City->value, $cairo, 'Nasr City'),
        'Maadi' => $add(PlaceKind::City->value, $cairo, 'Maadi'),
        'Giza' => $giza,
        'Dokki' => $add(PlaceKind::City->value, $giza, 'Dokki'),
    ];
}

/**
 * @param  TestResponse<Response>  $response
 * @return array<string, mixed>
 */
function dealershipsScreenErrors(TestResponse $response): array
{
    $errors = AdminBrowser::flashed($response, 'errors');

    if ($errors instanceof ViewErrorBag) {
        return $errors->getBag('default')->toArray();
    }

    return is_array($errors) ? ($errors['default']['messages'] ?? []) : [];
}

/**
 * @param  TestResponse<Response>  $response
 * @return list<string>
 */
function dealershipsScreenMenu(TestResponse $response): array
{
    $offered = [];

    $response->assertInertia(function (AssertableInertia $page) use (&$offered): void {
        foreach ($page->toArray()['props']['menu'] as $group) {
            foreach ($group['entries'] as $entry) {
                $offered[] = $group['key'].'/'.$entry['key'];
            }
        }
    });

    return $offered;
}

/** Every query of a page opened the second time (warm), one clock for both reads. */
function dealershipsScreenQueries(AdminBrowser $browser, string $uri): int
{
    $clock = CarbonImmutable::getTestNow();
    CarbonImmutable::setTestNow(CarbonImmutable::now());

    try {
        $browser->get($uri)->assertOk();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $browser->get($uri)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();
    } finally {
        CarbonImmutable::setTestNow($clock);
    }

    return $count;
}

/**
 * @param  list<array{fee: string, places: list<string>}>  $groups
 * @param  array<string, mixed>  $with
 * @return TestResponse<Response>
 */
function dealershipsScreenSave(AdminBrowser $browser, string $partner, array $groups = [], array $with = []): TestResponse
{
    return $browser->post("/admin/shipping/dealerships/{$partner}", [
        'store' => 'eg', 'version' => (int) (DB::table('shipping.dealerships')->where('partner_id', $partner)->value('version') ?? 0),
        'emails' => ['orders@delta.example', '', ''], 'email_locale' => 'ar', 'active' => true, 'notes' => '', 'groups' => $groups, ...$with,
    ]);
}

describe('the menu and who may open the screens (P9)', function () {
    it('offers Dealerships beside Carriers to whoever may view the carriers, and to no one else', function () {
        $viewer = dealershipsScreenSignIn(Fx::staffWith([P::CARRIERS_VIEW], ['eg']));
        expect(dealershipsScreenMenu($viewer->get('/admin')))->toContain('shipping/dealerships');
        $viewer->get('/admin/shipping/dealerships?store=eg')->assertOk();
        $viewer->get('/admin/shipping/dealerships?store=sa')->assertForbidden();

        $nobody = dealershipsScreenSignIn(Fx::staffWith([SalesPermissions::ORDER_VIEW], ['eg']));
        expect(dealershipsScreenMenu($nobody->get('/admin')))->not->toContain('shipping/dealerships');
        $nobody->get('/admin/shipping/dealerships')->assertForbidden();
    });
});

describe('the list, the mode and the switch (§3.2, §3.6)', function () {
    it('lists the store\'s dealerships, never its Partners or another store\'s, with their order side', function () {
        $places = dealershipsScreenPlaces();
        $browser = dealershipsScreenSuper();
        $delta = dealershipsScreenPartner('Delta');
        $nile = dealershipsScreenPartner('Nile');
        dealershipsScreenPartner('Horizon', 'PARTNER');
        dealershipsScreenPartner('Riyadh Motors', 'DEALERSHIP', 'sa');
        dealershipsScreenSave($browser, $delta, [['fee' => '50', 'places' => [$places['Cairo'], $places['Giza']]]], ['email_locale' => 'en']);

        $browser->get('/admin/shipping/dealerships?store=eg')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Shipping/Admin/Dealerships/Index')
            ->where('deliveryMode', 'CARRIERS')
            ->where('staffContactOnly', false)
            ->where('mayChangeMode', true)
            ->where('mayManage', true)
            ->has('dealerships', 2)
            ->where('dealerships.0.id', $delta)
            ->where('dealerships.0.setUp', true)
            ->where('dealerships.0.emails', ['orders@delta.example'])
            ->where('dealerships.0.emailLocale', 'en')
            ->where('dealerships.0.active', true)
            ->where('dealerships.0.areas', 2)
            ->where('dealerships.1.id', $nile)
            ->where('dealerships.1.setUp', false)
            ->where('stores', fn (Collection $stores): bool => $stores->pluck('code')->contains('sa')));
    });

    it('lets a Super Admin turn dealerships on, staff contact only with it, and nobody else', function () {
        $admin = dealershipsScreenSignIn(Fx::staffWith([P::CARRIERS_VIEW, P::CARRIERS_MANAGE], ['eg'], RoleLevel::Admin));
        $admin->get('/admin/shipping/dealerships?store=eg')->assertInertia(fn (AssertableInertia $page) => $page->where('mayChangeMode', false)->where('mayManage', true));

        expect(AdminBrowser::formError($admin->post('/admin/shipping/dealerships/mode', ['store' => 'eg', 'mode' => 'DEALERSHIPS'])))->not->toBeNull()
            ->and(AdminBrowser::formError($admin->post('/admin/shipping/dealerships/staff-contact', ['store' => 'eg', 'on' => true])))->not->toBeNull()
            ->and(DB::table('shipping.delivery_modes')->count())->toBe(0);

        $super = dealershipsScreenSuper();
        $response = $super->post('/admin/shipping/dealerships/mode', ['store' => 'eg', 'mode' => 'DEALERSHIPS']);
        expect(AdminBrowser::flashed($response, 'status'))->toBe('Delivery changed.');

        $super->get('/admin/shipping/dealerships?store=eg')->assertInertia(fn (AssertableInertia $page) => $page->where('deliveryMode', 'DEALERSHIPS')->where('staffContactOnly', true));

        // Said outright or refused: a missing or garbled value is never read as Off.
        expect(dealershipsScreenErrors($super->post('/admin/shipping/dealerships/staff-contact', ['store' => 'eg'])))->toHaveKey('on')
            ->and(dealershipsScreenErrors($super->post('/admin/shipping/dealerships/staff-contact', ['store' => 'eg', 'on' => 'maybe'])))->toHaveKey('on');
        $super->post('/admin/shipping/dealerships/staff-contact', ['store' => 'eg', 'on' => 'maybe'], ['HTTP_ACCEPT' => 'application/json'])->assertStatus(422);
        expect(DB::table('shipping.delivery_modes')->value('staff_contact_only'))->toBeTrue();

        $super->post('/admin/shipping/dealerships/staff-contact', ['store' => 'eg', 'on' => false]);
        $admin->get('/admin/shipping/dealerships?store=eg')->assertInertia(fn (AssertableInertia $page) => $page->where('deliveryMode', 'DEALERSHIPS')->where('staffContactOnly', false));
    });

    it('tells each page which mode the store uses, the page of the other mode linking to it', function () {
        $super = dealershipsScreenSuper();

        // Carriers (the default): Carriers is in use, Dealerships says so.
        $super->get('/admin/shipping/carriers?store=eg')->assertInertia(fn (AssertableInertia $page) => $page->where('deliveryMode', 'CARRIERS')
            ->where('translations', fn (Collection $words): bool => $words->has('shipping::admin_dealerships.other_mode.by_dealerships') && $words->has('shipping::admin_dealerships.other_mode.go_dealerships')));
        $super->get('/admin/shipping/dealerships?store=eg')->assertInertia(fn (AssertableInertia $page) => $page->where('deliveryMode', 'CARRIERS')
            ->where('translations', fn (Collection $words): bool => $words->get('shipping::admin_dealerships.other_mode.by_carriers') === 'This store delivers by carriers. Its dealerships are kept, unused, until it delivers by dealerships.'));

        $super->post('/admin/shipping/dealerships/mode', ['store' => 'eg', 'mode' => 'DEALERSHIPS']);
        $super->get('/admin/shipping/carriers?store=eg')->assertInertia(fn (AssertableInertia $page) => $page->where('deliveryMode', 'DEALERSHIPS'));
        $super->get('/admin/shipping/dealerships?store=eg')->assertInertia(fn (AssertableInertia $page) => $page->where('deliveryMode', 'DEALERSHIPS'));
        // Another store keeps its carriers.
        $super->get('/admin/shipping/carriers?store=sa')->assertInertia(fn (AssertableInertia $page) => $page->where('deliveryMode', 'CARRIERS'));
    });

    it('reads the list in a bounded number of queries, not one more per dealership', function () {
        $browser = dealershipsScreenSuper();
        dealershipsScreenSave($browser, dealershipsScreenPartner('Delta'));
        $one = dealershipsScreenQueries($browser, '/admin/shipping/dealerships?store=eg');
        dealershipsScreenSave($browser, dealershipsScreenPartner('Nile'));
        dealershipsScreenPartner('Sphinx');

        expect(dealershipsScreenQueries($browser, '/admin/shipping/dealerships?store=eg'))->toBe($one)
            ->and($one)->toBeLessThanOrEqual(DEALERSHIPS_SCREEN_LIST_QUERIES);
    });
});

describe('a dealership\'s Orders tab (§3.3, P8)', function () {
    it('shows its order side with its areas by fee, the agreed ones last', function () {
        $places = dealershipsScreenPlaces();
        $browser = dealershipsScreenSuper();
        $delta = dealershipsScreenPartner('Delta');
        dealershipsScreenSave($browser, $delta, [
            ['fee' => '', 'places' => [$places['Dokki']]],
            ['fee' => '75.50', 'places' => [$places['Giza']]],
            ['fee' => '50', 'places' => [$places['Maadi'], $places['Nasr City']]],
        ], ['notes' => 'Call first', 'active' => false])->assertSessionHasNoErrors();

        $browser->get("/admin/shipping/dealerships/{$delta}?store=eg")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Shipping/Admin/Dealerships/Show')
            ->where('id', $delta)
            ->where('nameEn', 'Delta')
            ->where('phones', ['+201001234567'])
            ->where('setUp', true)
            ->where('emails', ['orders@delta.example'])
            ->where('active', false)
            ->where('notes', 'Call first')
            ->where('version', 1)
            ->where('mayManage', true)
            ->where('pageHref', "/admin/content/partners/{$delta}")
            ->where('countries.0.code', 'EG')
            ->where('groups.0.fee.minor', 5000)
            ->where('groups.0.places.0.name', 'Maadi')
            ->where('groups.0.places.0.under', 'Cairo')
            ->where('groups.0.places.1.name', 'Nasr City')
            ->where('groups.1.fee.minor', 7550)
            ->where('groups.1.places.0.kind', 'REGION')
            ->where('groups.2.fee', null)
            ->where('groups.2.places.0.name', 'Dokki'));
    });

    it('says a refusal beside its box: the emails, an area another dealership serves', function () {
        $places = dealershipsScreenPlaces();
        $browser = dealershipsScreenSuper();
        $delta = dealershipsScreenPartner('Delta');
        $nile = dealershipsScreenPartner('Nile');
        dealershipsScreenSave($browser, $delta, [['fee' => '', 'places' => [$places['Cairo']]]]);

        expect(dealershipsScreenErrors(dealershipsScreenSave($browser, $nile, [], ['emails' => ['not an email']])))->toHaveKey('emails')
            ->and(dealershipsScreenErrors(dealershipsScreenSave($browser, $nile, [['fee' => '', 'places' => [$places['Cairo']]]]))['areas'][0] ?? null)->toContain('Delta')
            ->and(dealershipsScreenErrors(dealershipsScreenSave($browser, $nile, [['fee' => '5.123', 'places' => [$places['Giza']]]])))->toHaveKey('areas')
            ->and(DB::table('shipping.dealerships')->where('partner_id', $nile)->exists())->toBeFalse();
    });

    it('is the carriers\' managers\' (P9): a viewer reads the list without emails, and never opens the tab or saves', function () {
        $delta = dealershipsScreenPartner('Delta');
        dealershipsScreenSave(dealershipsScreenSuper(), $delta, [], ['notes' => 'Staff only']);
        $viewer = dealershipsScreenSignIn(Fx::staffWith([P::CARRIERS_VIEW], ['eg']));

        $viewer->get('/admin/shipping/dealerships?store=eg')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('mayManage', false)->where('dealerships.0.setUp', true)->where('dealerships.0.emails', []));
        $viewer->get("/admin/shipping/dealerships/{$delta}?store=eg")->assertForbidden();
        $viewer->get('/admin/shipping/dealerships/places?store=eg&country=EG')->assertForbidden();
        expect(AdminBrowser::formError(dealershipsScreenSave($viewer, $delta)))->not->toBeNull()
            ->and(DB::table('shipping.dealerships')->where('partner_id', $delta)->value('version'))->toBe(1);

        $manager = dealershipsScreenSignIn(Fx::staffWith([P::CARRIERS_VIEW, P::CARRIERS_MANAGE], ['eg'], RoleLevel::Admin));
        $manager->get("/admin/shipping/dealerships/{$delta}?store=eg")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('mayManage', true)->where('notes', 'Staff only'));
    });

    it('refuses a place of a country the store does not ship to, posted straight to the save', function () {
        $browser = dealershipsScreenSuper();
        $delta = dealershipsScreenPartner('Delta');
        $riyadh = Fx::asSystem(function (): string {
            if (! DB::table('platform.address_countries')->where('country_code', 'SA')->exists()) {
                app(AddAddressCountryHandler::class)->handle(new AddAddressCountry('SA'));
            }

            return app(AddPlaceHandler::class)->handle(new AddPlace('SA', PlaceKind::Region->value, null, 'منطقة الرياض', 'Riyadh Region'));
        });

        expect(AdminBrowser::formError(dealershipsScreenSave($browser, $delta, [['fee' => '', 'places' => [$riyadh]]])))->not->toBeNull()
            ->and(DB::table('shipping.dealerships')->where('partner_id', $delta)->exists())->toBeFalse();
    });

    it('is not found for a Partner or another store\'s dealership', function () {
        $browser = dealershipsScreenSuper();
        $partner = dealershipsScreenPartner('Horizon', 'PARTNER');
        $saudi = dealershipsScreenPartner('Riyadh Motors', 'DEALERSHIP', 'sa');

        $browser->get("/admin/shipping/dealerships/{$partner}?store=eg")->assertNotFound();
        $browser->get("/admin/shipping/dealerships/{$saudi}?store=eg")->assertNotFound();
        $browser->get("/admin/shipping/dealerships/{$saudi}?store=sa")->assertOk();
    });

    it('offers the store\'s governorates, then a governorate\'s cities, and nothing of a country it does not ship to', function () {
        $places = dealershipsScreenPlaces();
        $browser = dealershipsScreenSuper();

        $names = static function (TestResponse $response): array {
            /** @var list<array{name: string}> $rows */
            $rows = $response->assertOk()->json();
            $names = array_map(static fn (array $row): string => $row['name'], $rows);
            sort($names);

            return $names;
        };

        expect($names($browser->get('/admin/shipping/dealerships/places?store=eg&country=EG')))->toBe(['Cairo', 'Giza'])
            ->and($names($browser->get("/admin/shipping/dealerships/places?store=eg&country=EG&region={$places['Cairo']}")))->toBe(['Maadi', 'Nasr City'])
            ->and($browser->get('/admin/shipping/dealerships/places?store=eg&country=SA')->json())->toBe([]);
    });

    it('reads the page in a bounded number of queries, whatever its areas', function () {
        $places = dealershipsScreenPlaces();
        $browser = dealershipsScreenSuper();
        $delta = dealershipsScreenPartner('Delta');
        dealershipsScreenSave($browser, $delta, [['fee' => '50', 'places' => [$places['Nasr City']]]]);
        $one = dealershipsScreenQueries($browser, "/admin/shipping/dealerships/{$delta}?store=eg");
        dealershipsScreenSave($browser, $delta, [['fee' => '50', 'places' => [$places['Nasr City'], $places['Maadi']]], ['fee' => '', 'places' => [$places['Giza']]]]);

        expect(dealershipsScreenQueries($browser, "/admin/shipping/dealerships/{$delta}?store=eg"))->toBe($one)
            ->and($one)->toBeLessThanOrEqual(DEALERSHIPS_SCREEN_PAGE_QUERIES);
    });
});

describe('the "Orders" tab on a dealership\'s Content page (P8)', function () {
    it('is offered on a dealership\'s page to whoever manages the carriers, never on a Partner\'s', function () {
        $delta = dealershipsScreenPartner('Delta');
        $horizon = dealershipsScreenPartner('Horizon', 'PARTNER');
        $super = dealershipsScreenSuper();

        $super->get("/admin/content/partners/{$delta}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Content/Admin/Partners/Form')
            ->has('partnerTabs', 1)
            ->where('partnerTabs.0.key', 'orders')
            ->where('partnerTabs.0.label', 'Orders')
            ->where('partnerTabs.0.href', "/admin/shipping/dealerships/{$delta}?store=eg"));
        $super->get("/admin/content/partners/{$horizon}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('partnerTabs', 0));

        // A partners' editor who does not manage the carriers - viewing them included - gets the page alone (P9).
        $editor = dealershipsScreenSignIn(Fx::staffWith([ContentPermissions::PROJECT_MANAGE], ['eg']));
        $editor->get("/admin/content/partners/{$delta}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('partnerTabs', 0));
        $viewer = dealershipsScreenSignIn(Fx::staffWith([ContentPermissions::PROJECT_MANAGE, P::CARRIERS_VIEW], ['eg']));
        $viewer->get("/admin/content/partners/{$delta}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('partnerTabs', 0));
        $manager = dealershipsScreenSignIn(Fx::staffWith([ContentPermissions::PROJECT_MANAGE, P::CARRIERS_VIEW, P::CARRIERS_MANAGE], ['eg'], RoleLevel::Admin));
        $manager->get("/admin/content/partners/{$delta}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('partnerTabs.0.key', 'orders'));
    });
});
