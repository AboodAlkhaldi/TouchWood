<?php

declare(strict_types=1);

use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;

use function Pest\Laravel\seed;

/*
| The review's panel findings (owner, 2026-12-03, shop-design.md §18): the sidebar's current page is filled again, and
| the panel's fields have an edge that can be found on a white card, while the shop's keep theirs.
*/

// Deliberately no RefreshDatabase: the served application opens its own connection (PanelFrameTest).
beforeEach(function () {
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
});

function roundTwoSignIn(): mixed
{
    $email = (string) DB::table('access.staff_users')->where('id', Fx::staff(superAdmin: true))->value('email');

    return visit('/admin/sign-in')
        ->type('#email', $email)
        ->type('#password', Fx::STAFF_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs('/admin/sign-in/code')
        ->type('input[autocomplete="one-time-code"]', RecordingSecurityMessages::installed()->lastCode())
        ->click('button[type="submit"]')
        ->assertPathIs('/admin');
}

/** The alpha of a computed colour, 1 when it has none. */
const ROUND_TWO_ALPHA = "((c) => { const m = c.match(/rgba?\\(([^)]+)\\)/); if (!m) return null; const p = m[1].split(/[\\s,/]+/).filter(Boolean).map(Number); return p.length > 3 ? p[3] : 1; })";

it('fills the sidebar\'s current page and gives the panel\'s fields a darker edge', function () {
    $page = roundTwoSignIn();
    $page->navigate('/admin/products', BROWSER_SLOW_PAGE_LOAD);

    $current = $page->script(ROUND_TWO_ALPHA."(getComputedStyle(document.querySelector('[data-sidebar=\"menu-sub-button\"][data-active=\"true\"]')).backgroundColor)");
    $edge = $page->script(ROUND_TWO_ALPHA."(getComputedStyle(document.getElementById('product-search')).borderTopColor)");

    expect($current)->toBeGreaterThan(0.05)
        ->and($edge)->toBeGreaterThan(0.2);
});

it('keeps the shop\'s fields as they were', function () {
    $page = visit('/sa/en/sign-in');

    expect($page->script(ROUND_TWO_ALPHA."(getComputedStyle(document.getElementById('email')).borderTopColor)"))->toBeLessThan(0.1);
});
