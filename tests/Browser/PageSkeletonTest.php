<?php

declare(strict_types=1);

use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;

use function Pest\Laravel\seed;

/*
| Loading with a skeleton (owner, 2026-12-05, shop-design.md §19): a click to another page shows that page's skeleton
| in place of the content while the frame stays, and no progress line runs across the top. A watcher set before the
| click records whether the skeleton was ever drawn, however briefly the local server takes to answer.
*/

// Deliberately no RefreshDatabase: the served application opens its own connection (PanelFrameTest).
beforeEach(function () {
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
});

const SKELETON_WATCH = <<<'JS'
(() => {
  window.__skeleton = null;
  new MutationObserver(() => {
    const drawn = document.querySelector('[data-test="page-skeleton"]');
    if (drawn && window.__skeleton === null) window.__skeleton = drawn.getAttribute('data-shape');
  }).observe(document.body, { childList: true, subtree: true });
  return true;
})()
JS;

it('shows the next page as a skeleton inside the panel\'s frame, with no line across the top', function () {
    $email = (string) DB::table('access.staff_users')->where('id', Fx::staff(superAdmin: true))->value('email');
    $page = visit('/admin/sign-in')
        ->type('#email', $email)
        ->type('#password', Fx::STAFF_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs('/admin/sign-in/code')
        ->type('input[autocomplete="one-time-code"]', RecordingSecurityMessages::installed()->lastCode())
        ->click('button[type="submit"]')
        ->assertPathIs('/admin');

    // The skeleton is its own file, fetched once the page is shown: a click before it arrives simply keeps the page.
    expect(browserSoon($page, "performance.getEntriesByType('resource').some((entry) => entry.name.includes('PageSkeleton'))"))->toBeTrue();
    $page->script(SKELETON_WATCH);
    $page->click('[data-test="area-media"]');

    expect(browserUntil($page, "location.pathname === '/admin/media'"))->toBeTrue()
        ->and($page->script('window.__skeleton'))->toBe('list')
        ->and($page->script("document.getElementById('nprogress') === null"))->toBeTrue()
        // The frame stayed: the sidebar never left the page.
        ->and($page->script("document.querySelector('[data-slot=\"sidebar\"]') !== null"))->toBeTrue();
});
