<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\Catalog\Application\Command\ChooseInStore\ChooseInStore;
use Modules\Catalog\Application\Command\ChooseInStore\ChooseInStoreHandler;
use Modules\Catalog\Public\Enums\CatalogItem;
use Modules\Content\Application\Command\DeletePartner\DeletePartner;
use Modules\Content\Application\Command\DeletePartner\DeletePartnerHandler;
use Modules\Content\Application\Command\FillHomeSection\FillHomeSection;
use Modules\Content\Application\Command\FillHomeSection\FillHomeSectionHandler;
use Modules\Content\Application\Command\OrderPartners\OrderPartners;
use Modules\Content\Application\Command\OrderPartners\OrderPartnersHandler;
use Modules\Content\Application\Command\PublishPartner\PublishPartner;
use Modules\Content\Application\Command\PublishPartner\PublishPartnerHandler;
use Modules\Content\Application\Command\PublishProject\PublishProject;
use Modules\Content\Application\Command\PublishProject\PublishProjectHandler;
use Modules\Content\Application\Command\SavePartner\SavePartner;
use Modules\Content\Application\Command\SavePartner\SavePartnerHandler;
use Modules\Content\Application\Command\SaveProject\SaveProject;
use Modules\Content\Application\Command\SaveProject\SaveProjectHandler;
use Modules\Content\Application\Command\ShowHomeSection\ShowHomeSection;
use Modules\Content\Application\Command\ShowHomeSection\ShowHomeSectionHandler;
use Modules\Content\Application\Command\UnpublishPartner\UnpublishPartner;
use Modules\Content\Application\Command\UnpublishPartner\UnpublishPartnerHandler;
use Modules\Content\Application\ContentCache;
use Modules\Content\Application\ContentPermissions;
use Modules\Content\Application\Documents\DocumentInput;
use Modules\Content\Application\Sitemap\SitemapBuilder;
use Modules\Content\Domain\Exception\ContentError;
use Modules\Content\Domain\Exception\InvalidContentInput;
use Modules\Content\Domain\Exception\MissingEnglish;
use Modules\Content\Infrastructure\Eloquent\ContentCatalogUsage;
use Modules\Platform\Application\Command\DeleteMedia\DeleteMedia;
use Modules\Platform\Application\Command\DeleteMedia\DeleteMediaHandler;
use Modules\Platform\Domain\Exception\MediaInUse;
use Modules\Platform\Public\Contracts\PlatformApi;
use Shared\Application\Unauthorized;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Catalog\Support\CatalogProducts as Px;
use Tests\Modules\Content\Support\ContentFixtures as Cx;

use function Pest\Laravel\get;
use function Pest\Laravel\seed;

/*
| Partners (changes-2026-12.md §2, owner 2026-12-17; content.md §1.13b): a Partner and a Dealership published, the
| phones' rule per kind, the website https only, the map point kept, the home strip - its order, its tick, drawn from 6 -
| the logos moved in, a project naming its partner, the map with a point, with an address alone and with no key (and no
| frame from Google before the press), per store, hidden until the first is published, the sitemap, who is refused, and
| the queries each shop page asks, warm. Every helper here is named after this file's subject (a Pest file's functions are
| global).
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-17 09:00:00+00'));
    config(['services.google_maps.embed_key' => '']);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

/**
 * A partner saved as a draft by its editor in the store, any of DocumentInput's arguments replaced.
 *
 * @param  array<string, mixed>  $with
 */
function partnerDraft(string $name = 'Horizon', array $with = [], string $code = 'sa'): string
{
    static $made = 0;
    Cx::editor([ContentPermissions::PROJECT_MANAGE], [$code]);

    // Each its own Arabic address: the Arabic name drops the Latin words it is made from.
    return app(SavePartnerHandler::class)->handle(new SavePartner(new DocumentInput(...[
        'id' => null, 'storeId' => Fx::storeId($code), 'version' => 0, 'titleAr' => "شريك {$name}", 'titleEn' => $name, 'slugAr' => 'شريك-'.++$made,
        'partnerKind' => 'PARTNER', 'logoMediaId' => Cx::image(), ...$with,
    ])));
}

/**
 * A published partner.
 *
 * @param  array<string, mixed>  $with
 */
function partnerPublished(string $name = 'Horizon', array $with = [], string $code = 'sa'): string
{
    $id = partnerDraft($name, $with, $code);
    app(PublishPartnerHandler::class)->handle(new PublishPartner($id, 1));

    return $id;
}

/**
 * A published partner ticked for the strip, written straight to its tables: for the strip's cap, past what the writer lets
 * through. Its addresses `row-{n}` / `صف-{n}`.
 */
function partnerRow(int $n, string $code = 'sa'): string
{
    $id = strtolower((string) Str::ulid());
    $now = CarbonImmutable::now();
    DB::table('content.partners')->insert(['id' => $id, 'store_id' => Fx::storeId($code), 'kind' => 'PARTNER', 'status' => 'PUBLISHED', 'published_at' => $now, 'logo_media' => Cx::image(), 'phones' => '[]', 'on_strip' => true, 'strip_position' => $n, 'version' => 1, 'created_at' => $now, 'updated_at' => $now]);

    foreach (['ar' => "صف-{$n}", 'en' => "row-{$n}"] as $locale => $slug) {
        DB::table('content.partner_translations')->insert(['partner_id' => $id, 'locale' => $locale, 'store_id' => Fx::storeId($code), 'title' => "Row {$n}", 'slug' => $slug, 'body' => '{"blocks":[]}']);
    }

    return $id;
}

/** The refusal a change meets, as "box:rule" ("box:english" for MissingEnglish). */
function partnerRefusal(callable $change): string
{
    try {
        $change();
    } catch (InvalidContentInput $refused) {
        return "{$refused->attribute}:{$refused->rule}";
    } catch (MissingEnglish $missing) {
        return "{$missing->attribute}:english";
    } catch (ContentError $error) {
        return $error::class;
    }

    throw new LogicException('Not refused.');
}

/** A partner's current address in a language. */
function partnerSlug(string $id, string $locale = 'en'): string
{
    return (string) DB::table('content.partner_translations')->where('partner_id', $id)->where('locale', $locale)->value('slug');
}

/**
 * A shop page's props, as Inertia hands them; the page a fresh request.
 *
 * @return array<string, mixed>
 */
function partnerPage(string $url, string $component): array
{
    app()->forgetScopedInstances();
    $props = [];
    get($url)->assertOk()->assertInertia(function (AssertableInertia $page) use (&$props, $component): void {
        $page->component($component);
        $props = $page->toArray()['props'];
    });

    return $props;
}

/** The status a fresh request answers. */
function partnerStatus(string $url): int
{
    app()->forgetScopedInstances();

    return get($url)->getStatusCode();
}

/** How many queries a page asks, warm: once to fill the caches, then counted as a new request (as ShopPagesTest). */
function partnerQueries(string $url): int
{
    app()->forgetScopedInstances();
    get($url)->assertOk();
    app()->forgetScopedInstances();
    DB::flushQueryLog();
    DB::enableQueryLog();
    get($url)->assertOk();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

/** The store's logos band, filled and shown, as its editor. */
function partnerStripShown(string $code = 'sa'): void
{
    Cx::editor([ContentPermissions::HOMEPAGE_MANAGE], [$code]);
    $section = DB::table('content.home_sections')->where('store_id', Fx::storeId($code))->where('type', 'CLIENT_LOGOS')->first() ?? throw new LogicException('No logos band.');
    app(FillHomeSectionHandler::class)->handle(new FillHomeSection((string) $section->id, (int) $section->version, ['heading' => ['ar' => 'شركاؤنا', 'en' => 'Our partners']]));
    app(ShowHomeSectionHandler::class)->handle(new ShowHomeSection((string) $section->id, true));
}

/**
 * The home's logos band as the page draws it, or null when it is not drawn.
 *
 * @return list<array<string, mixed>>|null
 */
function partnerStrip(string $code = 'sa'): ?array
{
    foreach (partnerPage("/{$code}/en", 'Content/Storefront/Home')['sections'] as $section) {
        if ($section['type'] === 'CLIENT_LOGOS') {
            return $section['logos'];
        }
    }

    return null;
}

describe('the partner (§2.2)', function () {
    it('publishes a Partner with its logo alone, and a Dealership only with a phone', function () {
        $partner = partnerPublished('Horizon');
        $dealer = partnerDraft('Delta', ['partnerKind' => 'DEALERSHIP']);

        expect(partnerRefusal(fn () => app(PublishPartnerHandler::class)->handle(new PublishPartner($dealer, 1))))->toBe('phones:phone_required');

        Cx::editor([ContentPermissions::PROJECT_MANAGE]);
        app(SavePartnerHandler::class)->handle(new SavePartner(new DocumentInput(id: $dealer, storeId: null, version: 1, titleAr: 'شريك Delta', titleEn: 'Delta', partnerKind: 'DEALERSHIP', logoMediaId: Cx::image(), phones: ['00966 55 123 4567'])));
        app(PublishPartnerHandler::class)->handle(new PublishPartner($dealer, 2));

        expect(DB::table('content.partners')->where('id', $partner)->value('status'))->toBe('PUBLISHED')
            ->and(DB::table('content.partners')->where('id', $dealer)->first(['status', 'kind', 'phones']))->toEqual((object) ['status' => 'PUBLISHED', 'kind' => 'DEALERSHIP', 'phones' => '["+966551234567"]']);
    });

    it('refuses a Partner published with no logo, and a Dealership published keeps its phone', function () {
        $none = partnerDraft('Nologo', ['logoMediaId' => null]);

        expect(partnerRefusal(fn () => app(PublishPartnerHandler::class)->handle(new PublishPartner($none, 1))))->toBe('logo:required');

        $dealer = partnerPublished('Delta', ['partnerKind' => 'DEALERSHIP', 'phones' => ['+966551234567']]);
        Cx::editor([ContentPermissions::PROJECT_MANAGE]);

        expect(partnerRefusal(fn () => app(SavePartnerHandler::class)->handle(new SavePartner(new DocumentInput(id: $dealer, storeId: null, version: 2, titleAr: 'شريك Delta', titleEn: 'Delta', partnerKind: 'DEALERSHIP', logoMediaId: Cx::image(), phones: [])))))->toBe('phones:phone_required');
    });

    it('keeps up to 3 phones in E.164, each once', function () {
        expect(partnerRefusal(fn () => partnerDraft('A', ['phones' => ['12']])))->toBe('phones:phone')
            ->and(partnerRefusal(fn () => partnerDraft('B', ['phones' => ['+966551234567', '+966 55 123 4567']])))->toBe('phones:duplicate')
            ->and(partnerRefusal(fn () => partnerDraft('C', ['phones' => ['+966551234561', '+966551234562', '+966551234563', '+966551234564']])))->toBe('phones:too_many');
    });

    it('takes a website only as an https:// address', function () {
        expect(partnerRefusal(fn () => partnerDraft('A', ['website' => 'http://horizon.example'])))->toBe('website:https_link')
            ->and(partnerRefusal(fn () => partnerDraft('B', ['website' => '/pages/about'])))->toBe('website:https_link');

        $id = partnerDraft('C', ['website' => 'https://horizon.example']);

        expect(DB::table('content.partners')->where('id', $id)->value('website'))->toBe('https://horizon.example');
    });

    it('keeps the two numbers of the map point pasted, and refuses one out of range', function () {
        $id = partnerDraft('A', ['mapPoint' => 'https://www.google.com/maps/place/X/@24.71,46.67,17z/data=!3d24.7136!4d46.6753']);

        expect(DB::table('content.partners')->where('id', $id)->first(['latitude', 'longitude']))->toEqual((object) ['latitude' => '24.713600', 'longitude' => '46.675300'])
            ->and(partnerRefusal(fn () => partnerDraft('B', ['mapPoint' => '95, 46'])))->toBe('map_point:map_point');
    });

    it('takes a category only once switched on, and keeps one picked before', function () {
        $category = Px::category('Kitchens');
        $off = Px::category('Closed');
        DB::table('catalog.categories')->where('id', $off)->update(['is_active' => false]);

        expect(partnerRefusal(fn () => partnerDraft('A', ['categories' => [$off]])))->toBe('categories:category');

        $id = partnerDraft('B', ['categories' => [$category]]);
        DB::table('catalog.categories')->where('id', $category)->update(['is_active' => false]);
        Cx::editor([ContentPermissions::PROJECT_MANAGE]);
        app(SavePartnerHandler::class)->handle(new SavePartner(new DocumentInput(id: $id, storeId: null, version: 1, titleAr: 'شريك B', titleEn: 'B', partnerKind: 'PARTNER', logoMediaId: Cx::image(), categories: [$category])));

        expect(DB::table('content.partner_categories')->where('partner_id', $id)->pluck('category_id')->all())->toBe([$category]);
    });

    it('blocks the delete of a published partner\'s logo, and of a category a partner names', function () {
        $logo = Cx::image();
        $category = Px::category('Kitchens');
        partnerPublished('A', ['logoMediaId' => $logo, 'categories' => [$category]]);
        Fx::actAsStaff(Fx::staff(superAdmin: true));

        expect(fn () => app(DeleteMediaHandler::class)->handle(new DeleteMedia($logo)))->toThrow(MediaInUse::class)
            ->and(app(ContentCatalogUsage::class)->usesOf(CatalogItem::Category, [$category]))->toHaveCount(1);
    });
});

describe('the home strip (§2.4)', function () {
    it('draws the published partners ticked for it, in their dragged order, each opening our partner page', function () {
        $ids = array_map(static fn (int $n): string => partnerPublished("Partner {$n}", ['onStrip' => true]), range(1, 7));
        $unticked = partnerPublished('Unticked');
        partnerDraft('Draft', ['onStrip' => true]);
        partnerStripShown();

        $strip = partnerStrip();

        expect(array_column($strip ?? [], 'name'))->toBe(array_map(static fn (int $n): string => "Partner {$n}", range(1, 7)))
            ->and($strip[0]['link'] ?? null)->toBe('/partners/'.partnerSlug($ids[0]));

        // Dragged: the last first.
        Cx::editor([ContentPermissions::PROJECT_MANAGE]);
        $order = DB::table('content.partners')->where('store_id', Fx::storeId('sa'))->orderBy('strip_position')->pluck('id')->all();
        $moved = [$ids[6], ...array_values(array_diff($order, [$ids[6]]))];
        app(OrderPartnersHandler::class)->handle(new OrderPartners(Fx::storeId('sa'), $moved));

        expect(array_column(partnerStrip() ?? [], 'name')[0])->toBe('Partner 7')
            ->and(array_column(partnerStrip() ?? [], 'name'))->not->toContain('Unticked', 'Draft')
            ->and($unticked)->not->toBe('');
    });

    it('is not drawn with fewer than 6 partners ticked for it, and keeps its heading when drawn', function () {
        $ids = array_map(static fn (int $n): string => partnerPublished("Partner {$n}", ['onStrip' => true]), range(1, 6));
        partnerStripShown();

        expect(partnerStrip())->toHaveCount(6);

        Cx::editor([ContentPermissions::PROJECT_MANAGE]);
        app(UnpublishPartnerHandler::class)->handle(new UnpublishPartner($ids[0], 2));

        expect(partnerStrip())->toBeNull();
    });

    it('holds 40 partners at most: a 41st tick is refused, and the strip reads no more than 40', function () {
        array_map(static fn (int $n): string => partnerRow($n), range(1, 40));

        expect(partnerRefusal(fn () => partnerDraft('Forty-first', ['onStrip' => true])))->toBe('on_strip:too_many')
            ->and(__('content::errors.invalid_content_input.rules.too_many', ['attribute' => __('content::errors.fields.on_strip', [], 'en'), 'max' => 40], 'en'))->toBe('The home strip holds 40 at most.');

        // Unticked, it is saved; a 41st row written past the writer is not read.
        partnerDraft('Forty-first');
        partnerRow(41);
        partnerStripShown();

        expect(partnerStrip())->toHaveCount(40);
    });

    it('refuses an order that is not the store\'s whole list, each once', function () {
        $a = partnerPublished('A');
        partnerPublished('B');
        Cx::editor([ContentPermissions::PROJECT_MANAGE]);

        expect(partnerRefusal(fn () => app(OrderPartnersHandler::class)->handle(new OrderPartners(Fx::storeId('sa'), [$a]))))->toBe('partners:order');
    });
});

describe('the logos moved in (§2.4, §10 Q3 (a))', function () {
    it('makes each store\'s logos partners of the kind PARTNER, published and ticked for the strip in their order, once', function () {
        $section = (string) DB::table('content.home_sections')->where('store_id', Fx::storeId('sa'))->where('type', 'CLIENT_LOGOS')->value('id');
        $files = [];

        foreach ([['أكمي', 'Acme'], ['الأفق', null], ['Häfele', 'Häfele']] as $position => [$ar, $en]) {
            $files[] = $file = Cx::image();
            DB::table('content.home_section_media')->insert(['section_id' => $section, 'slot' => 'LOGO', 'position' => $position, 'media_id' => $file, 'name_ar' => $ar, 'name_en' => $en, 'link' => 'https://old.example']);
        }

        $migration = require dirname(__DIR__, 4).'/src/Modules/Content/Infrastructure/Persistence/Migrations/2026_12_17_100200_move_client_logos_into_partners.php';
        $migration->up();
        $migration->up();

        $rows = DB::table('content.partners as p')
            ->join('content.partner_translations as ar', static fn (JoinClause $text) => $text->on('ar.partner_id', '=', 'p.id')->where('ar.locale', 'ar'))
            ->join('content.partner_translations as en', static fn (JoinClause $text) => $text->on('en.partner_id', '=', 'p.id')->where('en.locale', 'en'))
            ->where('p.store_id', Fx::storeId('sa'))->orderBy('p.strip_position')
            ->get(['p.kind', 'p.status', 'p.on_strip', 'p.logo_media', 'p.website', 'p.phones', 'ar.title as name_ar', 'en.title as name_en', 'ar.slug as slug_ar', 'en.slug as slug_en'])->all();

        expect($rows)->toHaveCount(3)
            ->and(array_map(static fn (stdClass $row): array => [$row->kind, $row->status, (bool) $row->on_strip, $row->logo_media, $row->website, $row->phones], $rows))->toBe([
                ['PARTNER', 'PUBLISHED', true, $files[0], null, '[]'],
                ['PARTNER', 'PUBLISHED', true, $files[1], null, '[]'],
                ['PARTNER', 'PUBLISHED', true, $files[2], null, '[]'],
            ])
            // A language missing takes the other's; an address made from the name, a fallback where it gives no letters.
            ->and(array_map(static fn (stdClass $row): array => [$row->name_ar, $row->name_en, $row->slug_ar, $row->slug_en], $rows))->toBe([
                ['أكمي', 'Acme', 'أكمي', 'acme'],
                ['الأفق', 'الأفق', 'الأفق', 'partner'],
                ['Häfele', 'Häfele', 'شريك', 'hafele'],
            ])
            ->and(DB::table('content.home_section_media')->count())->toBe(0)
            ->and(DB::table('content.slug_history')->where('kind', 'PARTNER')->count())->toBe(6);

        // Reversed: the logos are back in the band, in their order, with no link.
        $migration->down();

        expect(DB::table('content.home_section_media')->where('section_id', $section)->orderBy('position')->pluck('media_id')->all())->toBe($files);

        // Run again after a rollback of this migration alone: no partner twice, the rows taken off the band.
        $migration->up();

        expect(DB::table('content.partners')->where('store_id', Fx::storeId('sa'))->count())->toBe(3)
            ->and(DB::table('content.home_section_media')->count())->toBe(0);
        app(ContentCache::class)->invalidate();
    });
});

describe('a project\'s partner (§2.4)', function () {
    it('links the project\'s "With" chip to its partner\'s page while the partner is published', function () {
        $partner = partnerPublished('Horizon');
        Cx::editor([ContentPermissions::PROJECT_MANAGE]);
        $project = app(SaveProjectHandler::class)->handle(new SaveProject(new DocumentInput(
            id: null, storeId: Fx::storeId('sa'), version: 0, titleAr: 'غرفة ملابس', titleEn: 'A dressing room', slugEn: 'dressing-room', bodyAr: 'القصة', bodyEn: 'The story', photos: [Cx::image()], partnerId: $partner,
        )));
        app(PublishProjectHandler::class)->handle(new PublishProject($project, 1));

        $page = partnerPage('/sa/en/projects/dressing-room', 'Content/Storefront/Project');

        expect($page['partnerSlug'])->toBe(partnerSlug($partner))
            ->and($page['partnerName'])->toBe('Horizon')
            ->and($page['clientName'])->toBeNull();

        Cx::editor([ContentPermissions::PROJECT_MANAGE]);
        app(UnpublishPartnerHandler::class)->handle(new UnpublishPartner($partner, 2));

        expect(partnerPage('/sa/en/projects/dressing-room', 'Content/Storefront/Project')['partnerSlug'])->toBeNull();
    });

    it('saves a project whose picked partner was deleted meanwhile with no partner, rather than refusing it', function () {
        $gone = partnerDraft('Gone');
        Cx::editor([ContentPermissions::PROJECT_MANAGE]);
        app(DeletePartnerHandler::class)->handle(new DeletePartner($gone));

        $project = app(SaveProjectHandler::class)->handle(new SaveProject(new DocumentInput(id: null, storeId: Fx::storeId('sa'), version: 0, titleAr: 'مشروع', titleEn: null, partnerId: $gone)));

        expect(DB::table('content.projects')->where('id', $project)->value('partner_id'))->toBeNull();
    });

    it('refuses another store\'s partner on a project', function () {
        $egypt = partnerDraft('Nile', code: 'eg');
        Cx::editor([ContentPermissions::PROJECT_MANAGE]);

        expect(partnerRefusal(fn () => app(SaveProjectHandler::class)->handle(new SaveProject(new DocumentInput(id: null, storeId: Fx::storeId('sa'), version: 0, titleAr: 'مشروع', titleEn: null, partnerId: $egypt)))))->toBe('partner:partner');
    });
});

describe('the pages (§2.3)', function () {
    it('hides the partners - 404 - until the first is published, then lists it (the footer\'s link: HomeAndFrameTest)', function () {
        expect(partnerStatus('/sa/en/partners'))->toBe(404);

        $draft = partnerDraft('Draft');

        expect(partnerStatus('/sa/en/partners'))->toBe(404)
            ->and(partnerStatus('/sa/en/partners/'.partnerSlug($draft)))->toBe(404);

        $id = partnerPublished('Horizon', ['cityAr' => 'جدة', 'cityEn' => 'Jeddah', 'countryAr' => 'السعودية', 'countryEn' => 'Saudi Arabia']);
        $list = partnerPage('/sa/en/partners', 'Content/Storefront/Partners');

        expect($list['partners'])->toHaveCount(1)
            ->and($list['partners'][0])->toMatchArray(['name' => 'Horizon', 'kind' => 'PARTNER', 'city' => 'Jeddah', 'country' => 'Saudi Arabia', 'slug' => partnerSlug($id)])
            ->and($list['partners'][0]['logo'])->not->toBeNull();
    });

    it('filters the list by kind and by country', function () {
        partnerPublished('Horizon', ['countryAr' => 'السعودية', 'countryEn' => 'Saudi Arabia']);
        partnerPublished('Delta', ['partnerKind' => 'DEALERSHIP', 'phones' => ['+966551234567'], 'countryAr' => 'الإمارات', 'countryEn' => 'UAE']);

        $all = partnerPage('/sa/en/partners', 'Content/Storefront/Partners');
        $dealers = partnerPage('/sa/en/partners?kind=DEALERSHIP', 'Content/Storefront/Partners');
        $saudi = partnerPage('/sa/en/partners?country=Saudi%20Arabia', 'Content/Storefront/Partners');

        expect(array_column($all['partners'], 'name'))->toBe(['Horizon', 'Delta'])
            ->and($all['kinds'])->toBe(['PARTNER', 'DEALERSHIP'])
            ->and($all['countries'])->toBe(['Saudi Arabia', 'UAE'])
            ->and(array_column($dealers['partners'], 'name'))->toBe(['Delta'])
            ->and($dealers['address']['noindex'])->toBeTrue()
            ->and(array_column($saudi['partners'], 'name'))->toBe(['Horizon']);
    });

    it('draws a partner\'s page: kind, place, phones, hours, website, categories as tiles and products as cards', function () {
        $p = Px::ready(['60 cm'], $category = Px::category('Kitchens'));
        Fx::asSystem(fn () => app(ChooseInStoreHandler::class)->handle(new ChooseInStore(Fx::storeId('sa'), $p['product'], true)));
        Px::onSale('sa', $p['product']);
        $id = partnerPublished('Delta', [
            'partnerKind' => 'DEALERSHIP', 'phones' => ['+966551234567', '+966112345678'], 'cityAr' => 'الرياض', 'cityEn' => 'Riyadh', 'countryAr' => 'السعودية', 'countryEn' => 'Saudi Arabia',
            'hoursAr' => 'من السبت إلى الخميس', 'hoursEn' => 'Saturday to Thursday', 'website' => 'https://delta.example', 'addressAr' => 'طريق الملك فهد', 'addressEn' => 'King Fahd Road',
            'bodyAr' => 'نبذة', 'bodyEn' => 'About us', 'photos' => [Cx::image(), Cx::image()], 'categories' => [$category], 'products' => [$p['product']],
        ]);

        $page = partnerPage('/sa/en/partners/'.partnerSlug($id), 'Content/Storefront/Partner');

        expect($page)->toMatchArray(['name' => 'Delta', 'kind' => 'DEALERSHIP', 'city' => 'Riyadh', 'country' => 'Saudi Arabia', 'addressLine' => 'King Fahd Road', 'phones' => ['+966551234567', '+966112345678'], 'hours' => 'Saturday to Thursday', 'website' => 'https://delta.example'])
            ->and($page['photos'])->toHaveCount(2)
            ->and($page['logo'])->not->toBeNull()
            ->and(array_column($page['categories'], 'slug'))->toBe([(string) DB::table('catalog.category_slugs')->where('category_id', $category)->where('locale', 'en')->where('is_current', true)->value('slug')])
            ->and($page['products'])->toHaveCount(1)
            ->and($page['address']['alternate'])->toBe(url('/sa/ar/partners/'.rawurlencode(partnerSlug($id, 'ar'))));
    });

    it('draws a partner\'s words as plain text: markup and a javascript: line are words, never code', function () {
        $id = partnerPublished('<script>alert(1)</script>', [
            'slugEn' => 'scripted', 'addressAr' => 'javascript:alert(2)', 'addressEn' => 'javascript:alert(2)', 'hoursAr' => '<img src=x onerror=alert(3)>', 'hoursEn' => '<img src=x onerror=alert(3)>',
            'cityAr' => '<b>جدة</b>', 'cityEn' => '<b>Jeddah</b>',
        ]);
        app()->forgetScopedInstances();
        $html = (string) get('/sa/en/partners/scripted')->assertOk()->getContent();
        $page = partnerPage('/sa/en/partners/scripted', 'Content/Storefront/Partner');

        expect($page)->toMatchArray(['name' => '<script>alert(1)</script>', 'addressLine' => 'javascript:alert(2)', 'hours' => '<img src=x onerror=alert(3)>', 'city' => '<b>Jeddah</b>'])
            ->and($html)->not->toContain('<script>alert(1)', '<img src=x', '<b>Jeddah', 'href="javascript:')
            ->and($id)->not->toBe('');
    });

    it('forwards a partner\'s old address to its new one', function () {
        $id = partnerPublished('Horizon');
        $old = partnerSlug($id);
        Cx::editor([ContentPermissions::PROJECT_MANAGE]);
        app(SavePartnerHandler::class)->handle(new SavePartner(new DocumentInput(id: $id, storeId: null, version: 2, titleAr: 'شريك Horizon', titleEn: 'Horizon', slugEn: 'horizon-co', partnerKind: 'PARTNER', logoMediaId: Cx::image())));

        app()->forgetScopedInstances();
        get("/sa/en/partners/{$old}")->assertStatus(301)->assertRedirect(url('/sa/en/partners/horizon-co'));
    });

    it('shows a partner only in its own store: an Egypt partner never in Saudi Arabia', function () {
        $egypt = partnerPublished('Nile', ['onStrip' => true], code: 'eg');

        expect(partnerStatus('/sa/en/partners'))->toBe(404)
            ->and(partnerStatus('/sa/en/partners/'.partnerSlug($egypt)))->toBe(404)
            ->and(partnerStatus('/eg/en/partners/'.partnerSlug($egypt)))->toBe(200);
    });

    it('lists the partners and each published partner in the store\'s sitemap, in both languages', function () {
        config(['app.url' => 'https://touchwood.test']);
        $id = partnerPublished('Horizon');
        partnerDraft('Draft');
        $store = Cx::store('sa');

        $xml = implode('', array_column(app(SitemapBuilder::class)->build($store, app(PlatformApi::class)->stores(), 'https://touchwood.test'), 'xml'));

        expect($xml)->toContain('<loc>https://touchwood.test/sa/en/partners</loc>', '<loc>https://touchwood.test/sa/ar/partners</loc>', '<loc>https://touchwood.test/sa/en/partners/'.partnerSlug($id).'</loc>')
            ->and($xml)->not->toContain('/partners/'.partnerSlug(DB::table('content.partners')->where('status', 'DRAFT')->value('id')));
    });
});

describe('the map (§2.3)', function () {
    it('uses the point when set, the address otherwise, in the page\'s language, from the key on the server', function () {
        config(['services.google_maps.embed_key' => 'test-key']);
        $point = partnerPublished('Point', ['mapPoint' => '24.7136, 46.6753', 'addressAr' => 'طريق', 'addressEn' => 'A road']);
        $street = partnerPublished('Street', ['addressAr' => 'طريق الملك فهد', 'addressEn' => 'King Fahd Road', 'cityAr' => 'الرياض', 'cityEn' => 'Riyadh']);
        $nowhere = partnerPublished('Nowhere');

        expect(partnerPage('/sa/en/partners/'.partnerSlug($point), 'Content/Storefront/Partner')['map'])->toBe('https://www.google.com/maps/embed/v1/place?key=test-key&q=24.7136%2C46.6753&language=en')
            ->and(partnerPage('/sa/ar/partners/'.rawurlencode(partnerSlug($street, 'ar')), 'Content/Storefront/Partner')['map'])->toBe('https://www.google.com/maps/embed/v1/place?key=test-key&q='.rawurlencode('طريق الملك فهد, الرياض').'&language=ar')
            ->and(partnerPage('/sa/en/partners/'.partnerSlug($nowhere), 'Content/Storefront/Partner'))->toMatchArray(['map' => null, 'mapLink' => null]);
    });

    it('is a link to Google Maps with no key on the server', function () {
        $id = partnerPublished('Point', ['mapPoint' => '24.7136, 46.6753']);

        expect(partnerPage('/sa/en/partners/'.partnerSlug($id), 'Content/Storefront/Partner'))->toMatchArray(['map' => null, 'mapLink' => 'https://www.google.com/maps/search/?api=1&query=24.7136%2C46.6753']);
    });

    it('draws no frame from Google before Show Map is pressed', function () {
        config(['services.google_maps.embed_key' => 'test-key']);
        $id = partnerPublished('Point', ['mapPoint' => '24.7136, 46.6753']);
        app()->forgetScopedInstances();
        $html = (string) get('/sa/en/partners/'.partnerSlug($id))->assertOk()->getContent();

        expect($html)->not->toContain('<iframe')
            ->and(preg_match('#<(iframe|script|link|img)[^>]+(src|href)="https://(www\.)?google\.com#i', $html))->toBe(0);
    });
});

describe('who may (P9)', function () {
    it('refuses a partner\'s changes to whoever lacks the projects\' permission, or holds it in another store', function () {
        $id = partnerDraft('Horizon');
        Cx::editor([ContentPermissions::PAGE_MANAGE]);

        expect(fn () => app(PublishPartnerHandler::class)->handle(new PublishPartner($id, 1)))->toThrow(Unauthorized::class)
            ->and(fn () => app(OrderPartnersHandler::class)->handle(new OrderPartners(Fx::storeId('sa'), [$id])))->toThrow(Unauthorized::class);

        Cx::editor([ContentPermissions::PROJECT_MANAGE], ['eg']);

        expect(fn () => app(SavePartnerHandler::class)->handle(new SavePartner(new DocumentInput(id: null, storeId: Fx::storeId('sa'), version: 0, titleAr: 'شريك', titleEn: null, partnerKind: 'PARTNER'))))->toThrow(Unauthorized::class);
    });
});

describe('the queries (owner, 2026-10-19: 8 a shop page is a target, not a cap)', function () {
    it('records the partners\' pages\' queries warm, for a guest, and the home\'s with its strip', function () {
        $p = Px::ready(['60 cm'], $category = Px::category('Kitchens'));
        Fx::asSystem(fn () => app(ChooseInStoreHandler::class)->handle(new ChooseInStore(Fx::storeId('sa'), $p['product'], true)));
        Px::onSale('sa', $p['product']);
        DB::table('catalog.categories')->where('id', $category)->update(['image_media_id' => Cx::image()]);
        $home = partnerQueries('/sa/en');
        partnerStripShown();
        $id = partnerPublished('Delta', ['partnerKind' => 'DEALERSHIP', 'phones' => ['+966551234567'], 'onStrip' => true, 'bodyAr' => "نبذة\n\n![صورة](image:1)", 'bodyEn' => 'About', 'imagesAr' => [1 => Cx::image()], 'photos' => [Cx::image()], 'categories' => [$category], 'products' => [$p['product']], 'mapPoint' => '24.7, 46.6']);
        array_map(static fn (int $n): string => partnerPublished("Partner {$n}", ['onStrip' => true]), range(1, 5));

        expect(partnerStrip())->toHaveCount(6);

        $counts = [
            'home before' => $home,
            'home' => partnerQueries('/sa/en'),
            'partners' => partnerQueries('/sa/en/partners'),
            'partner' => partnerQueries('/sa/en/partners/'.partnerSlug($id)),
        ];

        // Measured 2026-12-17, warm, as ShopPagesTest's: every page the frame's 6. The home's strip rides its cached Content
        // (the logos' one read and their files' addresses on a cold cache, as before): no query more. The partners 8: the
        // list (one query, filtered in PHP) and the logos' addresses. A partner 11: the item and its parts (files,
        // products, photos and categories in one), the files' addresses, the body image's sizes, the products' cards (1),
        // the category tiles' photos (1, from the menu's cached copy).
        expect($counts)->toBe(['home before' => 8, 'home' => 8, 'partners' => 8, 'partner' => 11]);
    });
});
