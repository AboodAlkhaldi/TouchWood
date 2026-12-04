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
| the panel's fields have an edge that can be found on a white card; since 2026-12-05 the shop's too.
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

/** The alpha of a computed colour in any notation (rgba, oklab or color() with "/ a"), 1 when it has none. */
const ROUND_TWO_ALPHA = '((c) => { const s = c.match(/\\/\\s*([\\d.]+)\\s*\\)$/); if (s) return Number(s[1]); const m = c.match(/^rgba\\([^,]+,[^,]+,[^,]+,\\s*([\\d.]+)\\)$/); return m ? Number(m[1]) : 1; })';

it('fills the sidebar\'s current page and gives the panel\'s fields a darker edge', function () {
    $page = roundTwoSignIn();
    $page->navigate('/admin/products', BROWSER_SLOW_PAGE_LOAD);

    $current = $page->script(ROUND_TWO_ALPHA."(getComputedStyle(document.querySelector('[data-sidebar=\"menu-sub-button\"][data-active=\"true\"]')).backgroundColor)");
    $edge = $page->script(ROUND_TWO_ALPHA."(getComputedStyle(document.getElementById('product-search')).borderTopColor)");

    expect($current)->toBeGreaterThan(0.05)
        ->and($edge)->toBeGreaterThan(0.2);
});

it('gives the shop\'s fields the same darker edge (owner, 2026-12-05, shop-design.md §19)', function () {
    $page = visit('/sa/en/sign-in');
    // The email box takes the focus on arrival; its edge at rest is read once the focus has left it.
    $page->script('document.activeElement?.blur()');

    expect($page->script(ROUND_TWO_ALPHA."(getComputedStyle(document.getElementById('email')).borderTopColor)"))->toBeGreaterThan(0.2);
});
