<?php

declare(strict_types=1);

use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\DB;
use Modules\Platform\Application\Command\ActivateStore\ActivateStore;
use Modules\Platform\Application\Command\ActivateStore\ActivateStoreHandler;
use Modules\Platform\Application\Command\DeactivateStore\DeactivateStore;
use Modules\Platform\Application\Command\DeactivateStore\DeactivateStoreHandler;
use Modules\Platform\Public\PlatformPermissions;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;

use function Pest\Laravel\seed;

/*
| The staff view in a real browser (access.md §1.11, amendment 64; frontend.md §2.2, §2.3): View
| Store in the panel's header opens the shop as the staff member - their one store at once, or the
| one chosen from its menu - with the line and the menu that lead back, and a Super Admin sees the
| store they are preparing while it is off.
|
| No RefreshDatabase - the suite keeps its data - so Egypt is switched on again afterwards.
*/

beforeEach(function () {
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
});

afterEach(function () {
    Fx::asSystem(fn () => app(ActivateStoreHandler::class)->handle(new ActivateStore('eg')));
});

function staffViewBrowserSignIn(string $staffId): mixed
{
    DB::table('access.staff_users')->where('id', $staffId)->update(['locale' => 'en']);
    $email = (string) DB::table('access.staff_users')->where('id', $staffId)->value('email');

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

it('opens the shop from the panel as the staff member, and goes back', function () {
    $page = staffViewBrowserSignIn(Fx::staffWith([PlatformPermissions::SETTINGS_VIEW], ['sa']));

    $page->click('[data-test="view-store"]');
    expect(browserUntil($page, "location.pathname === '/sa/en'"))->toBeTrue();

    $page->assertSeeIn('[data-test="staff-view-line"]', 'Staff view')
        ->assertPresent('[data-test="staff-view-menu"]')
        ->assertMissing('[data-test="shopper-menu"]')
        ->assertNoJavaScriptErrors();

    // From here on a phone (frontend.md §2.1): the staff view's line stays in sight, and nothing
    // scrolls sideways.
    $page->resize(375, 812);
    $page->assertVisible('[data-test="staff-view-line"]');
    expect(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    // The menu, on a phone at the top of the drawer's Account & settings (content.md §1.5, the owner's option C3):
    // the panel and the way out of the view, no account and no sign-out - within the screen.
    $page->click('[data-test="category-sheet-open"]');
    expect(browserUntil($page, "document.querySelector('[data-test=\"drawer-account\"]') !== null"))->toBeTrue();
    $page->click('[data-test="drawer-account"]')
        ->assertPresent('[data-test="drawer-staff-panel"]')
        ->assertPresent('[data-test="drawer-staff-leave"]')
        ->assertMissing('[data-test="drawer-sign-out"]')
        ->assertMissing('[data-test="drawer-orders"]');
    expect(browserUntil($page, "(() => { const sheet = document.querySelector('[data-test=\"category-sheet\"]'); if (!sheet || sheet.getAnimations().length > 0) return false; const box = sheet.getBoundingClientRect(); return box.left >= 0 && box.right <= window.innerWidth; })()"))->toBeTrue('the staff view\'s menu is wider than the screen');

    $page->click('[data-test="drawer-staff-leave"]');
    expect(browserUntil($page, "document.querySelector('[data-test=\"staff-view-line\"]') === null"))->toBeTrue();
    $page->assertPresent('a[href$="/sign-in"]');
});

it('takes a Super Admin into the off store they are preparing, from View Store\'s menu, and back to the panel', function () {
    Fx::asSystem(fn () => app(DeactivateStoreHandler::class)->handle(new DeactivateStore('eg')));
    $page = staffViewBrowserSignIn(Fx::staff(superAdmin: true));

    // More than one store: a menu of them, the off one marked (amendment 64).
    $page->click('[data-test="view-store"]')
        ->assertSeeIn('[data-test="view-store-eg"]', 'Egypt')
        ->assertSeeIn('[data-test="view-store-eg"]', 'Off')
        ->click('[data-test="view-store-eg"]');
    expect(browserUntil($page, "location.pathname === '/eg/en'"))->toBeTrue();
    $page->assertPresent('[data-test="staff-view-line"]')->assertNoJavaScriptErrors();
    $page->click('[data-test="country-switch"]');
    expect(browserUntil($page, "document.querySelector('[data-slot=\"static-select-content\"] [data-option=\"eg\"]')?.textContent.includes('(Off)')"))->toBeTrue('the off store is not marked Off in the country list');
    $page->keys('[data-slot="static-select-content"]', 'Escape');

    $page->click('[data-test="staff-view-back"]');
    expect(browserUntil($page, "location.pathname === '/admin'"))->toBeTrue();
});
