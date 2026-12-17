<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Modules\Access\Domain\ValueObject\RoleLevel;
use Modules\Content\Application\ContentPermissions;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\AdminBrowser;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;
use Tests\Modules\Content\Support\ContentFixtures as Cx;
use Tests\Modules\Content\Support\ContentScreen as Screen;

use function Pest\Laravel\seed;

/*
| Content › Partners over HTTP (changes-2026-12.md §2.5; content.md §1.13b): the list in the strip's order and its drag,
| a partner's page with its one tab, Save Draft and Publish with its own fields, a project's partner choice, who is
| refused (P9: the projects' permission), the menu entry and the queries. The rules are PartnersTest's.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['session.driver' => 'database', 'session.lottery' => [0, 100]]);
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
    Queue::fake();
    CarbonImmutable::setTestNow(CarbonImmutable::now()->subHour()->startOfSecond());
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

/**
 * @param  list<string>  $permissions
 * @param  list<string>  $stores
 */
function partnersScreenEditor(array $permissions = [ContentPermissions::PROJECT_MANAGE], array $stores = ['sa']): AdminBrowser
{
    return Screen::as(Fx::staffWith($permissions, $stores, RoleLevel::Admin));
}

/**
 * A partner's form as it posts.
 *
 * @param  array<string, mixed>  $with
 * @return array<string, mixed>
 */
function partnersScreenFields(array $with = []): array
{
    return [
        'store' => Fx::storeId('sa'), 'version' => 0, 'title_ar' => 'الأفق', 'title_en' => 'Horizon', 'slug_ar' => '', 'slug_en' => '', 'body_ar' => '', 'body_en' => '',
        'partner_kind' => 'DEALERSHIP', 'logo_media_id' => Cx::image(), 'country_ar' => 'السعودية', 'country_en' => 'Saudi Arabia', 'city_ar' => 'جدة', 'city_en' => 'Jeddah',
        'address_ar' => 'طريق الملك فهد', 'address_en' => 'King Fahd Road', 'hours_ar' => 'يوميًا', 'hours_en' => 'Every day', 'map_point' => '21.4858, 39.1925',
        'phones' => ['+966 55 123 4567'], 'website' => 'https://horizon.example', 'on_strip' => 1, 'intent' => 'draft', ...$with,
    ];
}

function partnersScreenId(): string
{
    return (string) DB::table('content.partners')->orderByDesc('updated_at')->value('id');
}

it('saves a partner\'s draft with its own fields, publishes it, and lists it in the strip\'s order', function () {
    $browser = partnersScreenEditor();

    $saved = $browser->post('/admin/content/partners', partnersScreenFields(), Screen::fromPage('/admin/content/partners/new'));
    $saved->assertRedirect('/admin/content/partners?store=sa');
    $id = partnersScreenId();

    expect(AdminBrowser::flashed($saved, 'status'))->toBe(__('content::admin_documents.partner.saved'))
        ->and(DB::table('content.partners')->where('id', $id)->first(['kind', 'on_strip', 'phones', 'website', 'latitude', 'longitude']))->toEqual((object) ['kind' => 'DEALERSHIP', 'on_strip' => true, 'phones' => '["+966551234567"]', 'website' => 'https://horizon.example', 'latitude' => '21.485800', 'longitude' => '39.192500'])
        ->and(DB::table('content.partner_translations')->where('partner_id', $id)->where('locale', 'en')->first(['country', 'city', 'address', 'hours']))->toEqual((object) ['country' => 'Saudi Arabia', 'city' => 'Jeddah', 'address' => 'King Fahd Road', 'hours' => 'Every day']);

    $browser->get("/admin/content/partners/{$id}")->assertOk()->assertInertia(fn (AssertableInertia $screen) => $screen
        ->component('Content/Admin/Partners/Form')
        ->where('kind', 'partner')
        ->where('pathPrefix', '/partners/')
        ->where('document.partner.kind', 'DEALERSHIP')
        ->where('document.partner.mapPoint', '21.4858,39.1925')
        ->where('document.partner.phones', ['+966551234567'])
        ->where('document.en.country', 'Saudi Arabia')
        ->has('catalogCategories'));

    $published = $browser->post("/admin/content/partners/{$id}", partnersScreenFields(['version' => 1, 'intent' => 'publish']), Screen::fromPage("/admin/content/partners/{$id}"));

    expect(AdminBrowser::flashed($published, 'status'))->toBe(__('content::admin_documents.partner.published'))
        ->and(DB::table('content.partners')->where('id', $id)->value('status'))->toBe('PUBLISHED');

    $browser->get('/admin/content/partners?store=sa')->assertOk()->assertInertia(fn (AssertableInertia $screen) => $screen
        ->component('Content/Admin/Partners/Index')
        ->has('partners', 1)
        ->where('partners.0.kind', 'DEALERSHIP')
        ->where('partners.0.countryEn', 'Saudi Arabia')
        ->where('partners.0.onStrip', true)
        ->where('onStrip', 1)
        ->where('stripMinimum', 6));
});

it('names a refused box under itself: a dealership\'s phone at Publish, an http website, a map point', function () {
    $browser = partnersScreenEditor();

    expect(Screen::errors($browser->post('/admin/content/partners', partnersScreenFields(['website' => 'http://horizon.example']), Screen::fromPage('/admin/content/partners/new'))))->toHaveKey('website')
        ->and(Screen::errors($browser->post('/admin/content/partners', partnersScreenFields(['map_point' => 'Jeddah']), Screen::fromPage('/admin/content/partners/new'))))->toHaveKey('map_point');

    $browser->post('/admin/content/partners', partnersScreenFields(['phones' => [], 'intent' => 'publish']), Screen::fromPage('/admin/content/partners/new'));
    $id = partnersScreenId();

    expect(DB::table('content.partners')->where('id', $id)->value('status'))->toBe('DRAFT')
        ->and(Screen::errors($browser->post("/admin/content/partners/{$id}", partnersScreenFields(['version' => 1, 'phones' => [], 'intent' => 'publish']), Screen::fromPage("/admin/content/partners/{$id}"))))->toHaveKey('phones');
});

it('drags the strip\'s order, whole', function () {
    $browser = partnersScreenEditor();

    foreach (['أ', 'ب'] as $n => $name) {
        $browser->post('/admin/content/partners', partnersScreenFields(['title_ar' => "شريك {$name}", 'title_en' => "Partner {$n}"]), Screen::fromPage('/admin/content/partners/new'));
    }

    $ids = array_map(strval(...), DB::table('content.partners')->orderBy('strip_position')->pluck('id')->all());
    $browser->post('/admin/content/partners/order', ['store' => Fx::storeId('sa'), 'ids' => array_reverse($ids)], Screen::fromPage('/admin/content/partners'))->assertRedirect();

    expect(array_map(strval(...), DB::table('content.partners')->orderBy('strip_position')->pluck('id')->all()))->toBe(array_reverse($ids));
});

it('offers a project its store\'s partners to pick', function () {
    $browser = partnersScreenEditor();
    $browser->post('/admin/content/partners', partnersScreenFields(), Screen::fromPage('/admin/content/partners/new'));

    $browser->get('/admin/content/projects/new?store=sa')->assertOk()->assertInertia(fn (AssertableInertia $screen) => $screen
        ->component('Content/Admin/Projects/Form')
        ->where('partners.0.nameEn', 'Horizon')
        ->where('partners.0.published', false));
});

it('refuses a project picking another store\'s partner, under the partner box', function () {
    partnersScreenEditor([ContentPermissions::PROJECT_MANAGE], ['eg'])->post('/admin/content/partners', partnersScreenFields(['store' => Fx::storeId('eg')]), Screen::fromPage('/admin/content/partners/new'));
    $egypt = partnersScreenId();
    $browser = partnersScreenEditor();

    $refused = $browser->post('/admin/content/projects', ['store' => Fx::storeId('sa'), 'version' => 0, 'title_ar' => 'مشروع', 'title_en' => 'A project', 'partner_id' => $egypt, 'intent' => 'draft'], Screen::fromPage('/admin/content/projects/new'));

    expect(Screen::errors($refused))->toHaveKey('partner')
        ->and(DB::table('content.projects')->count())->toBe(0);
});

it('refuses Partners to whoever lacks the projects\' permission, and another store\'s partner', function () {
    $pages = partnersScreenEditor([ContentPermissions::PAGE_MANAGE]);

    $pages->get('/admin/content/partners?store=sa')->assertForbidden();
    $pages->get('/admin/content/partners/new?store=sa')->assertForbidden();

    $browser = partnersScreenEditor();
    $browser->post('/admin/content/partners', partnersScreenFields(), Screen::fromPage('/admin/content/partners/new'));
    $id = partnersScreenId();

    // Another store's partner is none of theirs: not found, as every item (content.md §4.2).
    partnersScreenEditor([ContentPermissions::PROJECT_MANAGE], ['eg'])->get("/admin/content/partners/{$id}")->assertNotFound();
    expect(Screen::menu(partnersScreenEditor()))->toContain('partners')
        ->and(Screen::menu($pages))->not->toContain('partners');
});

it('costs few queries of its own', function () {
    $browser = partnersScreenEditor();
    $browser->post('/admin/content/partners', partnersScreenFields(), Screen::fromPage('/admin/content/partners/new'));
    $id = partnersScreenId();

    // Measured 2026-12-17: the panel's frame's 10 (AdminFrameQueryBudgetTest) and the page's own. The list 13: its rows in
    // one read and the logos' boxes. A partner's page 26: as a project's form (the item, its marks, address history and
    // links, files, products) plus Catalog's switched-on categories to pick; over Content's target of 15 of its own
    // (§4.2), recorded, not hidden (owner, 2026-10-19).
    expect([
        Screen::queries($browser, '/admin/content/partners?store=sa'),
        Screen::queries($browser, "/admin/content/partners/{$id}"),
    ])->toBe([13, 26]);
});
