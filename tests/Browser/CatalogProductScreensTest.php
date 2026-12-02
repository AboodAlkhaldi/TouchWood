<?php

declare(strict_types=1);

use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Application\CatalogPermissions as P;
use Modules\Catalog\Application\Command\AddAttribute\AddAttribute;
use Modules\Catalog\Application\Command\AddAttribute\AddAttributeHandler;
use Modules\Catalog\Application\Command\AddAttributeValue\AddAttributeValue;
use Modules\Catalog\Application\Command\AddAttributeValue\AddAttributeValueHandler;
use Modules\Catalog\Application\Command\AddBrand\AddBrand;
use Modules\Catalog\Application\Command\AddBrand\AddBrandHandler;
use Modules\Catalog\Application\Command\AddVariant\AddVariant;
use Modules\Catalog\Application\Command\AddVariant\AddVariantHandler;
use Modules\Catalog\Application\Command\AddVariantAttribute\AddVariantAttribute;
use Modules\Catalog\Application\Command\AddVariantAttribute\AddVariantAttributeHandler;
use Modules\Catalog\Application\Command\CreateProduct\CreateProduct;
use Modules\Catalog\Application\Command\CreateProduct\CreateProductHandler;
use Modules\Catalog\Application\Command\DeleteDraftVariant\DeleteDraftVariant;
use Modules\Catalog\Application\Command\DeleteDraftVariant\DeleteDraftVariantHandler;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;

use function Pest\Laravel\seed;

/*
| Catalog's products screens, in a real browser (catalog.md §4.4 S8, S9).
|
| The feature tests beside them prove what each page is handed and what the server does with what it
| sends. These prove a person can use them: adding a draft opens its page, which says what it still
| lacks; the tabs live in the address; the details save; a variant is added from its dialog; a search
| word is added; the page reads right to left in Arabic at a phone's width.
|
| No RefreshDatabase, for the reason written at the top of StaffScreensTest: every name here is made
| unique, as the rows stay. A photo is not chosen here - the plugin's server receives no file (lesson
| 117); the feature tests upload them.
*/

beforeEach(function () {
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
});

/**
 * @param  list<string>  $permissions
 */
function catalogProductBrowser(array $permissions, string $locale = 'en'): mixed
{
    $staffId = Fx::staffWith($permissions, ['*']);
    DB::table('access.staff_users')->where('id', $staffId)->update(['locale' => $locale]);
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

/** What a read gives once a save has landed, waited through the page (CatalogListScreensTest). */
function catalogProductBrowserSoon(mixed $page, Closure $read, Closure $holds): mixed
{
    $value = $read();

    for ($tries = 0; $tries < 50 && ! $holds($value); $tries++) {
        $page->wait(0.1);
        $value = $read();
    }

    return $value;
}

/** A number for names that must be new, from the clock (CatalogListScreensTest). */
function catalogProductBrowserFresh(): string
{
    return substr((string) hrtime(true), -12);
}

/** A draft, on a brand of its own - which is the default one only if it is the first. */
function catalogProductBrowserDraft(string $n): string
{
    return Fx::asSystem(function () use ($n): string {
        $brand = app(AddBrandHandler::class)->handle(new AddBrand("ماركة {$n}", "Brand {$n}", 'DISTRIBUTOR'));

        return app(CreateProductHandler::class)->handle(new CreateProduct("درج {$n}", "Drawer {$n}", $brand));
    });
}

it('adds a draft from the list, whose page opens saying what it still lacks', function () {
    $n = catalogProductBrowserFresh();
    // A brand to put it on: the first one ever made is the default the dialog chooses.
    Fx::asSystem(fn () => app(AddBrandHandler::class)->handle(new AddBrand("ماركة {$n}", "Brand {$n}", 'DISTRIBUTOR')));
    $page = catalogProductBrowser([P::PRODUCT_VIEW, P::PRODUCT_CREATE]);
    $page->navigate('/admin/products', BROWSER_PAGE_LOAD);
    $page->assertSee('Products');

    $page->click('[data-test="add-product"]')
        ->type('#product-name-ar', "مفصلة {$n}")
        ->type('#product-name-en', "Hinge {$n}")
        ->click('[data-test="confirm-product"]');

    $id = catalogProductBrowserSoon($page, fn () => DB::table('catalog.products')->where('name_en', "Hinge {$n}")->value('id'), fn ($value): bool => $value !== null);

    expect($id)->not->toBeNull()
        ->and(browserUntil($page, "window.location.pathname === '/admin/products/{$id}'"))->toBeTrue()
        ->and(browserUntil($page, "document.querySelector('[data-test=\"missing\"]')?.textContent.includes('an Arabic description')"))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('keeps the tab in the address, and saves the details once something changed', function () {
    $n = catalogProductBrowserFresh();
    $product = catalogProductBrowserDraft($n);
    $page = catalogProductBrowser([P::PRODUCT_VIEW, P::PRODUCT_UPDATE]);
    $page->navigate("/admin/products/{$product}", BROWSER_PAGE_LOAD);

    // Nothing changed yet: Save Details is out of reach, and says why (the tab is fetched as it opens).
    expect(browserUntil($page, "document.querySelector('[data-test=\"save-details\"]')?.getAttribute('aria-disabled') === 'true'"))->toBeTrue();

    $page->type('#details-name-en', "Quiet Drawer {$n}")
        ->click('[data-test="save-details"]');

    $saved = catalogProductBrowserSoon($page, fn () => DB::table('catalog.products')->where('id', $product)->value('name_en'), fn ($value): bool => $value === "Quiet Drawer {$n}");

    expect($saved)->toBe("Quiet Drawer {$n}");

    $page->click('[data-test="tab-search"]');

    expect(browserUntil($page, "window.location.search.includes('tab=search')"))->toBeTrue()
        ->and(browserUntil($page, "document.querySelector('[data-test=\"search-word\"]') !== null"))->toBeTrue();

    $page->type('#search-word', "rail{$n}")->click('[data-test="add-word"]');

    $words = catalogProductBrowserSoon($page, fn () => DB::table('catalog.product_search_words')->where('product_id', $product)->pluck('word')->all(), fn ($value): bool => $value !== []);

    expect($words)->toBe(["rail{$n}"]);

    // By keyboard: an arrow moves to the next tab without opening it, Enter opens it - a page of its
    // own - and focus is back on the tab chosen, not at the top of the page.
    $page->keys('[data-test="tab-search"]', 'ArrowRight');

    expect(browserUntil($page, "document.activeElement?.getAttribute('data-test') === 'tab-related'"))->toBeTrue()
        ->and($page->script('window.location.search.includes("tab=search")'))->toBeTrue();

    $page->keys('[data-test="tab-related"]', 'Enter');

    expect(browserUntil($page, "window.location.search.includes('tab=related') && document.querySelector('[data-test=\"related-RELATED\"]') !== null"))->toBeTrue()
        ->and(browserUntil($page, "document.activeElement?.getAttribute('data-test') === 'tab-related'"))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('adds a variant from its dialog, with a value of the product\'s variant attribute', function () {
    $n = catalogProductBrowserFresh();
    $product = catalogProductBrowserDraft($n);
    [$width, $value] = Fx::asSystem(function () use ($n, $product): array {
        $width = app(AddAttributeHandler::class)->handle(new AddAttribute("عرض {$n}", "Width {$n}", 'VARIANT'));
        $value = app(AddAttributeValueHandler::class)->handle(new AddAttributeValue($width, "ستون {$n}", "60 cm {$n}"));
        app(AddVariantAttributeHandler::class)->handle(new AddVariantAttribute($product, $width, []));

        return [$width, $value];
    });
    $code = substr($n, -9);
    $page = catalogProductBrowser([P::PRODUCT_VIEW, P::PRODUCT_UPDATE]);
    $page->navigate("/admin/products/{$product}?tab=variants", BROWSER_PAGE_LOAD);

    $page->click('[data-test="add-variant"]')
        ->type('#variant-code', $code);
    chooseOption($page, "#variant-value-{$width}", $value)
        ->click('[data-test="confirm-variant"]');

    $added = catalogProductBrowserSoon($page, fn () => DB::table('catalog.variants')->where('product_id', $product)->value('code'), fn ($found): bool => $found !== null);

    expect($added)->toBe($code)
        ->and(browserUntil($page, "[...document.querySelectorAll('tr[data-test^=\"variant-\"]')].some((row) => row.innerText.includes('60 cm {$n}'))"))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('turns Has Variants on, and adds a variant with a value made from its dialog', function () {
    $n = catalogProductBrowserFresh();
    $product = catalogProductBrowserDraft($n);
    $width = Fx::asSystem(fn (): string => app(AddAttributeHandler::class)->handle(new AddAttribute("عرض {$n}", "Width {$n}", 'VARIANT')));
    $code = substr($n, -9);
    $page = catalogProductBrowser([P::PRODUCT_VIEW, P::PRODUCT_UPDATE]);
    $page->navigate("/admin/products/{$product}?tab=variants", BROWSER_PAGE_LOAD);

    $page->click('[data-test="has-variants-switch"]');
    chooseOption($page, '#attribute-choice', $width)
        ->click('[data-test="confirm-attribute"]');

    $held = catalogProductBrowserSoon($page, fn () => DB::table('catalog.product_attributes')->where('product_id', $product)->pluck('attribute_id')->all(), fn ($found): bool => $found !== []);

    expect($held)->toBe([$width])
        ->and(browserUntil($page, "document.querySelector('[data-test=\"has-variants-switch\"]')?.getAttribute('aria-checked') === 'true'"))->toBeTrue();

    $page->click('[data-test="add-variant"]')
        ->type('#variant-code', $code)
        ->click("[data-test=\"variant-value-{$width}-new\"]")
        ->type('#new-value-ar', "ستون {$n}")
        ->type('#new-value-en', "60 cm {$n}")
        ->click('[data-test="confirm-new-value"]');

    // The value made is chosen in the variant's dialog, still open.
    expect(browserUntil($page, "(document.querySelector('#variant-value-{$width}')?.dataset.value ?? '') !== ''"))->toBeTrue();

    $page->click('[data-test="confirm-variant"]');

    $added = catalogProductBrowserSoon($page, fn () => DB::table('catalog.variants')->where('product_id', $product)->value('code'), fn ($found): bool => $found !== null);

    expect($added)->toBe($code)
        ->and(browserUntil($page, "[...document.querySelectorAll('tr[data-test^=\"variant-\"]')].some((row) => row.innerText.includes('60 cm {$n}'))"))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('moves a variant to the top from its menu', function () {
    $n = catalogProductBrowserFresh();
    $product = catalogProductBrowserDraft($n);
    [$first, $second] = Fx::asSystem(function () use ($n, $product): array {
        $width = app(AddAttributeHandler::class)->handle(new AddAttribute("عرض {$n}", "Width {$n}", 'VARIANT'));
        $sixty = app(AddAttributeValueHandler::class)->handle(new AddAttributeValue($width, "ستون {$n}", "60 cm {$n}"));
        $eighty = app(AddAttributeValueHandler::class)->handle(new AddAttributeValue($width, "ثمانون {$n}", "80 cm {$n}"));
        app(AddVariantAttributeHandler::class)->handle(new AddVariantAttribute($product, $width, []));

        return [
            app(AddVariantHandler::class)->handle(new AddVariant($product, substr($n, -9), [$width => $sixty])),
            // Ten digits: no nine-digit code another test cut from the clock can be it.
            app(AddVariantHandler::class)->handle(new AddVariant($product, '2'.substr($n, -9), [$width => $eighty])),
        ];
    });
    $page = catalogProductBrowser([P::PRODUCT_VIEW, P::PRODUCT_UPDATE]);
    $page->navigate("/admin/products/{$product}?tab=variants", BROWSER_PAGE_LOAD);

    $page->click("[data-test=\"variant-actions-{$second}\"]")
        ->click('[data-test="variant-top"]');

    $order = catalogProductBrowserSoon($page, fn () => DB::table('catalog.variants')->where('product_id', $product)->orderBy('position')->pluck('id')->all(), fn ($found): bool => $found === [$second, $first]);

    expect($order)->toBe([$second, $first])
        ->and(browserUntil($page, "document.querySelector('tbody tr')?.getAttribute('data-test') === 'variant-{$second}'"))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

/**
 * Each key pressed on the element, as dnd-kit's keyboard drag takes them (AddressFormatScreenTest).
 *
 * @param  list<string>  $keys
 */
function catalogProductBrowserKeys(mixed $page, string $selector, array $keys): void
{
    foreach ($keys as $key) {
        $page->keys($selector, [$key]);
        $page->wait(0.3);
    }
}

/**
 * A draft with two variants of a width of its own, as the shop's variant tests have them.
 *
 * @return array{product: string, width: string, first: string, second: string}
 */
function catalogProductBrowserTwoSizes(string $n): array
{
    $product = catalogProductBrowserDraft($n);

    return Fx::asSystem(function () use ($n, $product): array {
        $width = app(AddAttributeHandler::class)->handle(new AddAttribute("عرض {$n}", "Width {$n}", 'VARIANT'));
        $sixty = app(AddAttributeValueHandler::class)->handle(new AddAttributeValue($width, "ستون {$n}", "60 cm {$n}"));
        $eighty = app(AddAttributeValueHandler::class)->handle(new AddAttributeValue($width, "ثمانون {$n}", "80 cm {$n}"));
        app(AddVariantAttributeHandler::class)->handle(new AddVariantAttribute($product, $width, []));

        return [
            'product' => $product,
            'width' => $width,
            'first' => app(AddVariantHandler::class)->handle(new AddVariant($product, substr($n, -9), [$width => $sixty])),
            // Ten digits: no nine-digit code another test cut from the clock can be it.
            'second' => app(AddVariantHandler::class)->handle(new AddVariant($product, '2'.substr($n, -9), [$width => $eighty])),
        ];
    });
}

it('drags a variant into another place by its handle, from the keyboard', function () {
    ['product' => $product, 'first' => $first, 'second' => $second] = catalogProductBrowserTwoSizes(catalogProductBrowserFresh());
    $page = catalogProductBrowser([P::PRODUCT_VIEW, P::PRODUCT_UPDATE]);
    $page->navigate("/admin/products/{$product}?tab=variants", BROWSER_PAGE_LOAD);

    // Space picks the second row up, the up arrow moves it one place, Space puts it down.
    catalogProductBrowserKeys($page, '[data-test="variant-drag-1"]', ['Space', 'ArrowUp', 'Space']);

    $order = catalogProductBrowserSoon($page, fn () => DB::table('catalog.variants')->where('product_id', $product)->orderBy('position')->pluck('id')->all(), fn ($found): bool => $found === [$second, $first]);

    expect($order)->toBe([$second, $first])
        ->and(browserUntil($page, "document.querySelector('tbody tr')?.getAttribute('data-test') === 'variant-{$second}'"))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('says inside Remove… why an attribute stays, and turns Has Variants off once one variant is left', function () {
    ['product' => $product, 'width' => $width, 'second' => $second] = catalogProductBrowserTwoSizes(catalogProductBrowserFresh());
    $held = fn (): array => DB::table('catalog.product_attributes')->where('product_id', $product)->pluck('attribute_id')->all();
    $page = catalogProductBrowser([P::PRODUCT_VIEW, P::PRODUCT_UPDATE]);
    $page->navigate("/admin/products/{$product}?tab=variants", BROWSER_PAGE_LOAD);

    // Two variants would be alike without it: refused, said in the dialog, which stays open.
    $page->click("[data-test=\"attribute-actions-{$width}\"]")
        ->click('[data-test="remove-attribute"]')
        ->click('[data-test="confirm-remove-attribute"]');

    expect(browserUntil($page, "document.querySelector('[role=\"alertdialog\"] [data-test=\"form-error\"]') !== null"))->toBeTrue()
        ->and($held())->toBe([$width]);

    $page->click('[data-test="modal-cancel"]');
    Fx::asSystem(fn () => app(DeleteDraftVariantHandler::class)->handle(new DeleteDraftVariant($second)));
    $page->navigate("/admin/products/{$product}?tab=variants", BROWSER_PAGE_LOAD);

    $page->click('[data-test="has-variants-switch"]')
        ->click('[data-test="confirm-remove-attribute"]');

    expect(catalogProductBrowserSoon($page, $held, fn ($found): bool => $found === []))->toBe([])
        ->and(browserUntil($page, "document.querySelector('[data-test=\"has-variants-switch\"]')?.getAttribute('aria-checked') === 'false'"))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

/*
| A box says nothing until Save is pressed (frontend.md §1.7; catalog.md amendment 16(f)): a letter in
| a variant's code stays silent with Add Variant in reach; the press sends nothing, says the rule and
| focuses the box, which then follows what is typed - an eleventh digit is said too (ProductCode: 1 to
| 10 digits) - until the code is right and Add Variant adds it.
*/
it('says a letter typed in a variant\'s code only when Add Variant is pressed, and adds nothing until the code is right', function () {
    $n = catalogProductBrowserFresh();
    $product = catalogProductBrowserDraft($n);
    $page = catalogProductBrowser([P::PRODUCT_VIEW, P::PRODUCT_UPDATE]);
    $page->navigate("/admin/products/{$product}?tab=variants", BROWSER_PAGE_LOAD);
    $variants = DB::table('catalog.variants')->where('product_id', $product)->count();

    $page->click('[data-test="add-variant"]')
        ->typeSlowly('#variant-code', '12a', 20);
    $page->wait(0.3);

    expect($page->script('document.getElementById("variant-code-error")'))->toBeNull()
        ->and($page->script('document.getElementById("variant-code").getAttribute("aria-invalid")'))->toBeNull()
        ->and($page->script('document.querySelector(\'[data-test="confirm-variant"]\').getAttribute("aria-disabled")'))->toBeNull();

    $page->click('[data-test="confirm-variant"]');

    expect(browserUntil($page, 'document.getElementById("variant-code-error")?.textContent === "Code takes the digits 0 to 9 only." && document.activeElement?.id === "variant-code"'))->toBeTrue()
        ->and($page->script('document.getElementById("variant-code").getAttribute("aria-invalid")'))->toBe('true');
    $page->wait(0.5);
    expect(DB::table('catalog.variants')->where('product_id', $product)->count())->toBe($variants);

    $page->type('#variant-code', '12345678901');
    expect(browserUntil($page, 'document.getElementById("variant-code-error")?.textContent === "Code is at most 10 digits."'))->toBeTrue();

    $code = substr($n, -9);
    $page->type('#variant-code', $code);
    expect(browserUntil($page, 'document.getElementById("variant-code-error") === null'))->toBeTrue();

    $page->click('[data-test="confirm-variant"]');

    $added = catalogProductBrowserSoon($page, fn () => DB::table('catalog.variants')->where('product_id', $product)->value('code'), fn ($found): bool => $found !== null);

    expect($added)->toBe($code);
    $page->assertNoJavaScriptErrors();
});

it('reads right to left in Arabic, at a phone\'s width, with nothing wider than the screen', function () {
    $product = catalogProductBrowserDraft(catalogProductBrowserFresh());
    $page = catalogProductBrowser([P::PRODUCT_VIEW], 'ar');
    $page->resize(375, 812);
    $page->navigate("/admin/products/{$product}", BROWSER_PAGE_LOAD);

    $page->assertSee('التفاصيل');

    // Measured once the tab is in: it is fetched as it opens.
    expect(browserUntil($page, "document.querySelector('[data-test=\"details-name-ar\"]') !== null"))->toBeTrue()
        ->and($page->script('document.documentElement.dir'))->toBe('rtl')
        ->and(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    // The Photos tab: its hidden file box once took its full width and pushed the page sideways (the phone
    // audit, 2026-10-29).
    $page->navigate("/admin/products/{$product}?tab=photos", BROWSER_PAGE_LOAD);

    expect(browserUntil($page, "document.querySelector('[data-test=\"gallery-files\"]') !== null"))->toBeTrue()
        ->and(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue('the Photos tab scrolls sideways');

    $page->navigate('/admin/products', BROWSER_PAGE_LOAD);

    expect(browserUntil($page, "document.querySelector('[data-test=\"product-search\"]') !== null"))->toBeTrue()
        ->and(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    // On a phone the filters fold behind a Filters button, so the first product shows first (shop-design.md §18 point 7).
    expect(browserSoon($page, "getComputedStyle(document.getElementById('product-filters')).display === 'none'"))->toBeTrue('the filters are open on a phone');
    $page->click('[data-test="filters-toggle"]');
    expect(browserSoon($page, "getComputedStyle(document.getElementById('product-filters')).display !== 'none'"))->toBeTrue('the Filters button opens nothing');

    // Under 640 px each product reads as a card and the table's row is not drawn (round 3 #15), in
    // Arabic and in English: the draft made above is the newest, the list's first.
    foreach (['ar', 'en'] as $locale) {
        browserPanelLanguage($page, $locale);
        $page->navigate('/admin/products', BROWSER_PAGE_LOAD);

        expect(browserSoon($page, "document.documentElement.lang === '{$locale}'"))->toBeTrue()
            ->and(browserRowIsCard($page, '[data-test="product-card-'.$product.'"]', '[data-test="product-'.$product.'"]'))->toBeTrue("{$locale}: the product is not a card");
    }

    $page->assertNoJavaScriptErrors();
});

it('gives the Photos tab its videos: a link said wrong when Add Video is pressed, each added, titled, dragged and removed, saved at once, in both languages and on a phone (S4.4)', function () {
    foreach (['en' => 'Paste a YouTube link.', 'ar' => 'الصق رابطًا من يوتيوب.'] as $locale => $paste) {
        $product = catalogProductBrowserDraft(catalogProductBrowserFresh());
        $kept = fn (): array => DB::table('catalog.product_videos')->where('product_id', $product)->orderBy('position')->get(['video_id', 'title_en'])->map(fn ($row): array => [$row->video_id, $row->title_en])->all();
        $page = catalogProductBrowser([P::PRODUCT_VIEW, P::PRODUCT_UPDATE], $locale);
        $page->navigate("/admin/products/{$product}?tab=photos", BROWSER_PAGE_LOAD);
        expect(browserUntil($page, "document.querySelector('#video-link') !== null"))->toBeTrue("{$locale}: no link box");

        // A wrong link says nothing as it is typed; Add Video adds nothing, says it and focuses the box.
        $page->type('#video-link', 'https://www.youtube.com/@touchwood');
        $page->wait(0.3);
        expect($page->script("document.querySelector('#video-link').getAttribute('aria-invalid') === null && ! (document.getElementById('video-link-error')?.textContent ?? '').includes('{$paste}')"))->toBeTrue("{$locale}: the link was said wrong before Add Video was pressed");
        $page->click('[data-test="video-add"]');
        expect(browserSoon($page, "document.querySelector('#video-link').getAttribute('aria-invalid') === 'true' && (document.getElementById('video-link-error')?.textContent ?? '').includes('{$paste}') && document.activeElement?.id === 'video-link'"))->toBeTrue("{$locale}: the link was not said wrong when Add Video was pressed")
            ->and($kept())->toBe([]);
        $page->clear('#video-link')->type('#video-link', 'https://youtu.be/dQw4w9WgXcQ');
        expect(browserSoon($page, "document.querySelector('#video-link').getAttribute('aria-invalid') === null && ! (document.getElementById('video-link-error')?.textContent ?? '').includes('{$paste}')"))->toBeTrue("{$locale}: the fixed link was still said wrong");
        $page->click('[data-test="video-add"]');
        expect(catalogProductBrowserSoon($page, $kept, fn (array $found): bool => count($found) === 1))->toBe([['dQw4w9WgXcQ', null]]);
        // Add Video is busy while the list is saved, and takes no press then: the next is pressed once it is free.
        expect(browserSoon($page, "document.querySelector('[data-test=\"video-thumb\"]')?.getAttribute('src') === 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg' && document.querySelector('[data-test=\"video-add\"]')?.getAttribute('aria-busy') === null"))->toBeTrue();
        // No https:// typed, and Enter in the box: added, as by Add Video (the review of 5b).
        $page->type('#video-link', 'www.youtube.com/watch?v=aqz-KE-bpKQ&t=3');
        $page->keys('#video-link', ['Enter']);
        expect(catalogProductBrowserSoon($page, $kept, fn (array $found): bool => count($found) === 2))->toBe([['dQw4w9WgXcQ', null], ['aqz-KE-bpKQ', null]]);

        // A title is saved once its box is left.
        expect(browserSoon($page, "document.querySelector('[data-test=\"video-title-en-1\"]') !== null && document.querySelector('[data-test=\"video-add\"]')?.getAttribute('aria-busy') === null"))->toBeTrue();
        $page->type('[data-test="video-title-en-1"]', 'Big Buck Bunny');
        $page->click('[data-test="video-link"]');
        expect(catalogProductBrowserSoon($page, $kept, fn (array $found): bool => ($found[1][1] ?? null) === 'Big Buck Bunny'))->toBe([['dQw4w9WgXcQ', null], ['aqz-KE-bpKQ', 'Big Buck Bunny']]);

        // Dragged from the keyboard, the order saved; removed, gone.
        expect(browserSoon($page, "document.querySelector('[data-test=\"video-drag-1\"]') !== null && document.querySelector('[data-test=\"video-add\"]')?.getAttribute('aria-busy') === null"))->toBeTrue();
        catalogProductBrowserKeys($page, '[data-test="video-drag-1"]', ['Space', 'ArrowUp', 'Space']);
        expect(catalogProductBrowserSoon($page, $kept, fn (array $found): bool => ($found[0][0] ?? null) === 'aqz-KE-bpKQ'))->toBe([['aqz-KE-bpKQ', 'Big Buck Bunny'], ['dQw4w9WgXcQ', null]]);
        // A title box is named by its video, not its place, so its check moves with it (the review of 5b).
        expect(browserSoon($page, "document.querySelector('#video_title_en_aqz-KE-bpKQ')?.value === 'Big Buck Bunny'"))->toBeTrue("{$locale}: the title box is not named by its video");
        expect(browserSoon($page, "document.querySelector('[data-test=\"video-remove-1\"]') !== null && document.querySelector('[data-test=\"video-add\"]')?.getAttribute('aria-busy') === null"))->toBeTrue();
        $page->click('[data-test="video-remove-1"]');
        expect(catalogProductBrowserSoon($page, $kept, fn (array $found): bool => count($found) === 1))->toBe([['aqz-KE-bpKQ', 'Big Buck Bunny']]);

        $page->resize(375, 812);
        expect(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue("{$locale}: the Photos tab scrolls sideways");
        $page->assertNoJavaScriptErrors();
    }
});
