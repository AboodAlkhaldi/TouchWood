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
use Modules\Catalog\Application\Command\AddCategory\AddCategory;
use Modules\Catalog\Application\Command\AddCategory\AddCategoryHandler;
use Modules\Catalog\Application\Command\AddLabel\AddLabel;
use Modules\Catalog\Application\Command\AddLabel\AddLabelHandler;
use Modules\Catalog\Application\Command\AddWarranty\AddWarranty;
use Modules\Catalog\Application\Command\AddWarranty\AddWarrantyHandler;
use Modules\Catalog\Application\Command\AddWordPair\AddWordPair;
use Modules\Catalog\Application\Command\AddWordPair\AddWordPairHandler;
use Modules\Catalog\Application\Command\CreateProduct\CreateProduct;
use Modules\Catalog\Application\Command\CreateProduct\CreateProductHandler;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;

use function Pest\Laravel\seed;

/*
| Catalog's list screens, in a real browser (catalog.md §4.4 S1–S7, amendment 13).
|
| The feature tests beside them prove what each screen is handed and what the server does with what
| it sends. These prove a person can use them: that each dialog draws, takes what is typed and saves
| it, that deactivating a brand reads the products it reaches before asking for their fate, and that
| a page reads right to left in Arabic at a phone's width.
|
| No RefreshDatabase, for the reason written at the top of StaffScreensTest: every name here is made
| unique, as the rows stay. A photo is not chosen here - the plugin's server receives no file (lesson
| 117); uploading one is the feature tests' (CatalogListScreensTest).
*/

beforeEach(function () {
    // The suite serves the application in this process, which inherits phpunit.xml's "array"
    // session driver - one that keeps nothing between requests.
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
});

/**
 * Signed in to the panel, through its real screens, as someone holding these Catalog jobs with All
 * stores, reading the panel in this language.
 *
 * @param  list<string>  $permissions
 */
function catalogListBrowser(array $permissions, string $locale = 'en'): mixed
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

/**
 * What a read gives once a save has landed: a click only sends the form, so it is read again for
 * up to five seconds until it holds. Waited through the page, never `usleep()`: the application is
 * served by this same process, which must keep serving while the test waits (MediaAndAuditScreenTest).
 */
function catalogListBrowserSoon(mixed $page, Closure $read, Closure $holds): mixed
{
    $value = $read();

    for ($tries = 0; $tries < 50 && ! $holds($value); $tries++) {
        $page->wait(0.1);
        $value = $read();
    }

    return $value;
}

/**
 * A number for names that must be new: the rows of earlier runs stay, and an Arabic name keeps only
 * its letters and digits for its address, so two names apart only in Latin letters would collide.
 * Read from the clock, so two calls - and two runs - never give the same.
 */
function catalogListBrowserFresh(): string
{
    return substr((string) hrtime(true), -12);
}

function catalogListBrowserBrand(string $n, string $nameEn): string
{
    return Fx::asSystem(fn (): string => app(AddBrandHandler::class)->handle(new AddBrand("ماركة {$n}", "{$nameEn} {$n}", 'DISTRIBUTOR')));
}

/**
 * Every brand's id in the brands' order, as the screen reads it.
 *
 * @return list<string>
 */
function catalogListBrowserBrandOrder(): array
{
    return array_values(array_map('strval', DB::table('catalog.brands')->orderBy('position')->orderBy('name_en')->orderBy('id')->pluck('id')->all()));
}

/**
 * A row's ⋯ menu opened from the middle of the screen. The toast an order's save shows sits in the
 * corner at the foot of the page for some seconds, over the buttons of the last rows - and these
 * lists grow every run, their rows kept - so a click there can wait on it until it times out (seen
 * once in four runs, 2026-10-11).
 */
function catalogListBrowserMenu(mixed $page, string $selector): mixed
{
    $page->script("document.querySelector('{$selector}')?.scrollIntoView({ block: 'center' })");
    // A row at the foot of a long list cannot come to the middle, and the toast sits over its ⋯ (measured 2026-11-12:
    // elementFromPoint at the button's centre was the toast). The toasts' place is the panel's frame (Toasts.tsx), so
    // the test lets presses through them, once per page, by one rule - the toast is not what this test is about.
    $page->script("(() => { if (document.getElementById('test-toasts-through') === null) { const rule = document.createElement('style'); rule.id = 'test-toasts-through'; rule.textContent = '[data-sonner-toaster], [data-sonner-toaster] * { pointer-events: none !important; }'; document.head.appendChild(rule); } })()");

    return $page->click($selector);
}

/**
 * Keys pressed on an element one at a time, a moment apart: dnd-kit measures the rows after each
 * one, and keys sent in the same instant arrive before it has (AddressFormatScreenTest).
 *
 * @param  list<string>  $keys
 */
function catalogListBrowserKeys(mixed $page, string $selector, array $keys): void
{
    foreach ($keys as $key) {
        $page->keys($selector, [$key]);
        $page->wait(0.3);
    }
}

it('orders the brands by dragging a row by its handle, and moves one to the top from its menu', function () {
    $alpha = catalogListBrowserBrand(catalogListBrowserFresh(), 'Alpha');
    $beta = catalogListBrowserBrand(catalogListBrowserFresh(), 'Beta');

    // Each added last: the two end the list, Alpha then Beta.
    expect(array_slice(catalogListBrowserBrandOrder(), -2))->toBe([$alpha, $beta]);

    $page = catalogListBrowser([P::BRAND_MANAGE]);
    $page->navigate('/admin/brands', BROWSER_PAGE_LOAD);

    // dnd-kit's keyboard drag on the row's handle: Space picks Beta up, the up arrow moves it one
    // place, Space puts it down - and the order is saved when dropped, with no Save button.
    catalogListBrowserKeys($page, "[data-test=\"drag-brand-{$beta}\"]", ['Space', 'ArrowUp', 'Space']);

    $dragged = catalogListBrowserSoon($page, fn (): array => array_slice(catalogListBrowserBrandOrder(), -2), fn (array $ids): bool => $ids === [$beta, $alpha]);

    expect($dragged)->toBe([$beta, $alpha])
        // The page shows the order saved.
        ->and(browserUntil($page, "[...document.querySelectorAll('tbody tr')].map((row) => row.dataset.test).slice(-2).join() === 'brand-{$beta},brand-{$alpha}'"))->toBeTrue();

    // Move to Top, from Alpha's ⋯ menu.
    catalogListBrowserMenu($page, "[data-test=\"brand-actions-{$alpha}\"]")
        ->click('[data-test="move-top"]');

    $first = catalogListBrowserSoon($page, fn (): ?string => catalogListBrowserBrandOrder()[0] ?? null, fn (?string $id): bool => $id === $alpha);

    expect($first)->toBe($alpha)
        ->and(browserUntil($page, "document.querySelector('tbody tr')?.dataset.test === 'brand-{$alpha}'"))->toBeTrue();

    // Move to Bottom, from the same menu: Alpha goes last.
    catalogListBrowserMenu($page, "[data-test=\"brand-actions-{$alpha}\"]")
        ->click('[data-test="move-bottom"]');

    $last = catalogListBrowserSoon($page, fn (): ?string => array_slice(catalogListBrowserBrandOrder(), -1)[0] ?? null, fn (?string $id): bool => $id === $alpha);

    expect($last)->toBe($alpha)
        ->and(browserUntil($page, "[...document.querySelectorAll('tbody tr')].at(-1)?.dataset.test === 'brand-{$alpha}'"))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('orders the labels by dragging a row by its handle', function () {
    $n = catalogListBrowserFresh();
    $add = fn (string $nameEn): string => Fx::asSystem(fn (): string => app(AddLabelHandler::class)->handle(new AddLabel("شارة {$n}", "{$nameEn} {$n}", 'blue')));
    $sale = $add('Sale');
    $new = $add('New');
    $order = fn (): array => array_slice(array_values(array_map('strval', DB::table('catalog.labels')->orderBy('position')->orderBy('name_en')->orderBy('id')->pluck('id')->all())), -2);

    // Each added last: the two end the list, Sale then New.
    expect($order())->toBe([$sale, $new]);

    $page = catalogListBrowser([P::LABEL_MANAGE]);
    $page->navigate('/admin/labels', BROWSER_PAGE_LOAD);

    catalogListBrowserKeys($page, "[data-test=\"drag-label-{$new}\"]", ['Space', 'ArrowUp', 'Space']);

    expect(catalogListBrowserSoon($page, $order, fn (array $ids): bool => $ids === [$new, $sale]))->toBe([$new, $sale])
        ->and(browserUntil($page, "[...document.querySelectorAll('tbody tr')].map((row) => row.dataset.test).slice(-2).join() === 'label-{$new},label-{$sale}'"))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('orders a parent\'s sub-categories in the store shown by dragging, saved for that store alone', function () {
    $n = catalogListBrowserFresh();
    $top = Fx::asSystem(fn (): string => app(AddCategoryHandler::class)->handle(new AddCategory("خزائن {$n}", "Cabinets {$n}")));
    $doors = Fx::asSystem(fn (): string => app(AddCategoryHandler::class)->handle(new AddCategory("أبواب {$n}", "Doors {$n}", $top)));
    $shelves = Fx::asSystem(fn (): string => app(AddCategoryHandler::class)->handle(new AddCategory("رفوف {$n}", "Shelves {$n}", $top)));
    $place = fn (string $store, string $id): int => (int) DB::table('catalog.store_category_ranks')->where('store_id', Fx::storeId($store))->where('category_id', $id)->value('rank');

    // Each added last among its siblings, in every store.
    expect([$place('eg', $doors), $place('eg', $shelves)])->toBe([1, 2]);

    $page = catalogListBrowser([P::CATEGORY_RANK]);
    $page->navigate('/admin/categories?store=eg', BROWSER_PAGE_LOAD);

    // The first level opens with the page: its children are rows, each with its handle.
    catalogListBrowserKeys($page, "[data-test=\"drag-category-{$shelves}\"]", ['Space', 'ArrowUp', 'Space']);

    $places = catalogListBrowserSoon($page, fn (): array => [$place('eg', $shelves), $place('eg', $doors)], fn (array $now): bool => $now === [1, 2]);

    expect($places)->toBe([1, 2])
        // Egypt's menu only: the base store keeps its order.
        ->and([$place('sa', $doors), $place('sa', $shelves)])->toBe([1, 2]);

    // Move to Top, from Doors' ⋯ menu: first among its siblings again, in Egypt alone.
    catalogListBrowserMenu($page, "[data-test=\"category-actions-{$doors}\"]")
        ->click('[data-test="move-top"]');

    expect(catalogListBrowserSoon($page, fn (): array => [$place('eg', $doors), $place('eg', $shelves)], fn (array $now): bool => $now === [1, 2]))->toBe([1, 2])
        ->and(browserUntil($page, "(() => { const rows = [...document.querySelectorAll('tbody tr')].map((row) => row.dataset.test); return rows.indexOf('category-{$doors}') >= 0 && rows.indexOf('category-{$doors}') < rows.indexOf('category-{$shelves}'); })()"))->toBeTrue()
        ->and([$place('sa', $doors), $place('sa', $shelves)])->toBe([1, 2]);

    $page->assertNoJavaScriptErrors();
});

it('adds a brand from its dialog, and deactivates another after reading the products it reaches', function () {
    $n = catalogListBrowserFresh();
    // Two brands, each its own number: the first one ever made is the default, which never goes (§1.6).
    catalogListBrowserBrand(catalogListBrowserFresh(), 'Keep');
    $brand = catalogListBrowserBrand(catalogListBrowserFresh(), 'Leaving');
    $product = Fx::asSystem(fn (): string => app(CreateProductHandler::class)->handle(new CreateProduct("درج {$n}", "Drawer {$n}", $brand)));

    $page = catalogListBrowser([P::BRAND_MANAGE]);
    $page->navigate('/admin/brands', BROWSER_PAGE_LOAD);
    $page->assertSee('Brands');

    $page->click('[data-test="add-brand"]')
        ->type('#brand-name-ar', "هيتش {$n}")
        ->type('#brand-name-en', "Hettich {$n}");
    chooseOption($page, '#brand-agency', 'EXCLUSIVE_AGENT')
        ->click('[data-test="confirm-brand"]');

    $added = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.brands')->where('name_en', "Hettich {$n}")->first(['id', 'agency_type']),
        fn ($row): bool => $row !== null,
    );

    // No place typed: it goes last in the brands' order (amendment 16(d)).
    expect($added?->agency_type)->toBe('EXCLUSIVE_AGENT')
        ->and(array_slice(catalogListBrowserBrandOrder(), -1))->toBe([$added?->id]);

    // The fates dialog reads the brand's products when it opens, and says how many before its button.
    $page->click("[data-test=\"brand-actions-{$brand}\"]")
        ->click('[data-test="deactivate-brand"]');

    expect(browserUntil($page, 'document.querySelector(\'[data-test="reached-count"]\')?.textContent === "Products it reaches: 1."'))->toBeTrue();
    $page->assertSee('cannot be ordered');

    $page->click('[data-test="confirm-deactivate"]');

    $state = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.brands')->where('id', $brand)->value('is_active'),
        fn ($active): bool => $active === false,
    );

    expect($state)->toBeFalse()
        ->and(DB::table('catalog.products')->where('id', $product)->value('hidden_by_brand'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('shows the tree for the store chosen, folds and opens a branch, and adds a category under another', function () {
    $n = catalogListBrowserFresh();
    $top = Fx::asSystem(fn (): string => app(AddCategoryHandler::class)->handle(new AddCategory("مطابخ {$n}", "Kitchens {$n}")));
    $child = Fx::asSystem(fn (): string => app(AddCategoryHandler::class)->handle(new AddCategory("أدراج {$n}", "Drawers {$n}", $top)));

    $page = catalogListBrowser([P::CATEGORY_MANAGE, P::CATEGORY_RANK]);
    $page->navigate('/admin/categories?store=eg', BROWSER_PAGE_LOAD);
    $page->assertSee('Categories');

    // The first level opens with the page; its button folds a branch and opens it again.
    expect($page->script('document.querySelector("[data-test=\"store-filter\"]").textContent'))->toBe('Egypt')
        ->and($page->script("document.querySelector('[data-test=\"category-{$child}\"]') !== null"))->toBeTrue();

    $page->click("[data-test=\"toggle-{$top}\"]");

    expect(browserUntil($page, "document.querySelector('[data-test=\"category-{$child}\"]') === null"))->toBeTrue()
        ->and($page->script("document.querySelector('[data-test=\"toggle-{$top}\"]').getAttribute('aria-expanded')"))->toBe('false');

    $page->click("[data-test=\"toggle-{$top}\"]");

    expect(browserUntil($page, "document.querySelector('[data-test=\"category-{$child}\"]') !== null"))->toBeTrue();

    $page->click('[data-test="add-category"]')
        ->type('#category-name-ar', "مقابض {$n}")
        ->type('#category-name-en', "Handles {$n}");
    chooseOption($page, '#category-parent', $top)
        ->click('[data-test="confirm-add-category"]');

    $parent = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.categories')->where('name_en', "Handles {$n}")->value('parent_id'),
        fn ($id): bool => $id !== null,
    );

    expect($parent)->toBe($top);
    $page->assertNoJavaScriptErrors();
});

it('adds a colour attribute, opens it, and gives it a value with its swatch', function () {
    $n = catalogListBrowserFresh();
    $page = catalogListBrowser([P::ATTRIBUTE_MANAGE]);
    $page->navigate('/admin/attributes', BROWSER_PAGE_LOAD);
    $page->assertSee('Attributes');

    $page->click('[data-test="add-attribute"]')
        ->type('#attribute-name-ar', "لون {$n}")
        ->type('#attribute-name-en', "Colour {$n}");
    chooseOption($page, '#attribute-kind', 'VARIANT')
        ->click('#attribute-colour')
        ->click('[data-test="confirm-attribute"]');

    $attribute = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.attributes')->where('name_en', "Colour {$n}")->first(['id', 'is_colour']),
        fn ($row): bool => $row !== null,
    );

    expect($attribute?->is_colour)->toBeTrue();

    $page->navigate("/admin/attributes/{$attribute?->id}", BROWSER_PAGE_LOAD);
    $page->click('[data-test="add-value"]')
        ->type('#value-name-ar', "أزرق {$n}")
        ->type('#value-name-en', "Blue {$n}")
        ->type('#value-swatch', '#336699')
        ->click('[data-test="confirm-value"]');

    $swatch = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.attribute_values')->where('name_en', "Blue {$n}")->value('swatch'),
        fn ($value): bool => $value !== null,
    );

    expect($swatch)->toBe('#336699')
        ->and(browserUntil($page, "document.body.innerText.includes('Blue {$n}')"))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('adds a label by its meaning and strength, shown as it will look', function () {
    $n = catalogListBrowserFresh();
    $page = catalogListBrowser([P::LABEL_MANAGE]);
    $page->navigate('/admin/labels', BROWSER_PAGE_LOAD);

    $page->click('[data-test="add-label"]')
        ->type('#label-name-ar', "عرض {$n}")
        ->type('#label-name-en', "Offer {$n}")
        ->click('#meaning-warning')
        ->click('#strength-subtle');

    expect(browserUntil($page, "document.querySelector('[data-test=\"label-preview\"]')?.textContent.includes('Offer {$n}')"))->toBeTrue();

    $page->click('[data-test="confirm-label"]');

    $tone = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.labels')->where('name_en', "Offer {$n}")->value('tone'),
        fn ($value): bool => $value !== null,
    );

    expect($tone)->toBe('amber-subtle');
    $page->assertNoJavaScriptErrors();
});

it('adds a warranty for life, with its terms as typed', function () {
    $n = catalogListBrowserFresh();
    $page = catalogListBrowser([P::WARRANTY_MANAGE]);
    $page->navigate('/admin/warranties', BROWSER_PAGE_LOAD);

    $page->click('[data-test="add-warranty"]')
        ->type('#warranty-name-ar', "ضمان {$n}")
        ->type('#warranty-name-en', "Lifetime {$n}")
        ->click('#warranty-lifetime')
        ->type('#warranty-terms-ar', 'يشمل المفصلات.')
        ->type('#warranty-terms-en', 'Covers the hinges.')
        ->click('[data-test="confirm-warranty"]');

    $row = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.warranties')->where('name_en', "Lifetime {$n}")->first(['period_months', 'terms_en']),
        fn ($value): bool => $value !== null,
    );

    expect($row?->period_months)->toBeNull()
        ->and((string) $row?->terms_en)->toContain('Covers the hinges.');
    $page->assertNoJavaScriptErrors();
});

/*
| A box says nothing until Save is pressed (frontend.md §1.7; catalog.md amendment 16(f)): the owner's
| own case, a letter typed into a number box, stays silent with Save in reach; Save then sends nothing,
| says the rule under the box and focuses it, and from then on the box follows what is typed until it
| holds a number in its range.
*/
it('says a letter typed in the period only when Save is pressed, and sends nothing until the period is right', function () {
    $n = catalogListBrowserFresh();
    $page = catalogListBrowser([P::WARRANTY_MANAGE]);
    $page->navigate('/admin/warranties', BROWSER_PAGE_LOAD);

    $page->click('[data-test="add-warranty"]')
        ->type('#warranty-name-ar', "ضمان {$n}")
        ->type('#warranty-name-en', "Two Years {$n}")
        ->type('#warranty-terms-ar', 'يشمل المفصلات.')
        ->type('#warranty-terms-en', 'Covers the hinges.');

    // A fresh box says nothing, and Save is in reach.
    expect($page->script('document.getElementById("warranty-period-error")'))->toBeNull()
        ->and($page->script('document.querySelector(\'[data-test="confirm-warranty"]\').getAttribute("aria-disabled")'))->toBeNull();

    // Typed wrong, it still says nothing, and Save stays in reach.
    $page->typeSlowly('#warranty-period', '2a', 20);
    $page->wait(0.3);

    expect($page->script('document.getElementById("warranty-period-error")'))->toBeNull()
        ->and($page->script('document.getElementById("warranty-period").getAttribute("aria-invalid")'))->toBeNull()
        ->and($page->script('document.querySelector(\'[data-test="confirm-warranty"]\').getAttribute("aria-disabled")'))->toBeNull();

    // Pressed, it sends nothing, says the rule and puts the focus on the box.
    $page->click('[data-test="confirm-warranty"]');

    expect(browserUntil($page, 'document.getElementById("warranty-period-error")?.textContent === "Months takes numbers only." && document.activeElement?.id === "warranty-period"'))->toBeTrue()
        ->and($page->script('document.getElementById("warranty-period").getAttribute("aria-invalid")'))->toBe('true');
    $page->wait(0.5);
    expect(DB::table('catalog.warranties')->where('name_en', "Two Years {$n}")->exists())->toBeFalse();

    // Out of its range, it says the range.
    $page->type('#warranty-period', '601');
    expect(browserUntil($page, 'document.getElementById("warranty-period-error")?.textContent === "Months is from 1 to 600."'))->toBeTrue();

    $page->type('#warranty-period', '24');
    expect(browserUntil($page, 'document.getElementById("warranty-period-error") === null'))->toBeTrue();

    $page->click('[data-test="confirm-warranty"]');

    $period = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.warranties')->where('name_en', "Two Years {$n}")->value('period_months'),
        fn ($value): bool => $value !== null,
    );

    expect($period)->toBe(24);
    $page->assertNoJavaScriptErrors();
});

it('sends nothing when Save is pressed with a required box untouched, says every rule and focuses the first', function () {
    $page = catalogListBrowser([P::WARRANTY_MANAGE]);
    $page->navigate('/admin/warranties', BROWSER_PAGE_LOAD);
    $before = DB::table('catalog.warranties')->count();

    $page->click('[data-test="add-warranty"]')
        ->click('[data-test="confirm-warranty"]');

    expect(browserUntil($page, 'document.getElementById("warranty-name-ar-error")?.textContent === "Arabic name is required."'))->toBeTrue()
        ->and($page->script('document.getElementById("warranty-name-en-error")?.textContent'))->toBe('English name is required.')
        ->and($page->script('document.getElementById("warranty-period-error")?.textContent'))->toBe('Months is required.')
        ->and($page->script('document.activeElement?.id'))->toBe('warranty-name-ar');

    $page->wait(0.5);
    expect(DB::table('catalog.warranties')->count())->toBe($before);
    $page->assertNoJavaScriptErrors();
});

it('adds a word pair and deletes another', function () {
    $n = catalogListBrowserFresh();
    $old = Fx::asSystem(fn (): string => app(AddWordPairHandler::class)->handle(new AddWordPair("rail{$n}", "runner{$n}")));
    $page = catalogListBrowser([P::SEARCH_WORD_MANAGE]);
    $page->navigate('/admin/search-words', BROWSER_PAGE_LOAD);
    $page->assertSee('Search Words');

    $page->click('[data-test="add-pair"]')
        ->type('#pair-word-a', "hinge{$n}")
        ->type('#pair-word-b', "مفصلة{$n}")
        ->click('[data-test="confirm-pair"]');

    $added = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.word_pairs')->where('word_a', "hinge{$n}")->orWhere('word_b', "hinge{$n}")->exists(),
        fn ($value): bool => $value === true,
    );

    expect($added)->toBeTrue();

    $page->click("[data-test=\"pair-{$old}\"] [data-test=\"delete-pair\"]")
        ->click('[data-test="confirm-delete-pair"]');

    $gone = catalogListBrowserSoon(
        $page,
        fn () => DB::table('catalog.word_pairs')->where('id', $old)->exists(),
        fn ($value): bool => $value === false,
    );

    expect($gone)->toBeFalse();
    $page->assertNoJavaScriptErrors();
});

it('reads right to left in Arabic, at a phone\'s width, with nothing wider than the screen', function () {
    $page = catalogListBrowser([P::LABEL_MANAGE], 'ar');
    // Signed in at desktop size first: a phone-sized sign-in types before React takes the form over
    // (lesson 118).
    $page->resize(375, 812);
    $page->navigate('/admin/labels', BROWSER_PAGE_LOAD);

    $page->assertSee('الشارات');

    expect($page->script('document.documentElement.dir'))->toBe('rtl')
        ->and(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

/*
| Under 640 px each row of a list reads as a card and the table's row is not drawn (round 3 #15): a
| word pair, an attribute's value, and a brand, a label, a warranty and an attribute on their lists, in each language.
*/
it('draws a word pair, an attribute\'s value and each list\'s rows as cards at a phone\'s width', function (string $locale) {
    $n = catalogListBrowserFresh();
    $pair = Fx::asSystem(fn (): string => app(AddWordPairHandler::class)->handle(new AddWordPair("shelf{$n}", "rack{$n}")));
    ['attribute' => $attribute, 'value' => $value] = Fx::asSystem(function () use ($n): array {
        $attribute = app(AddAttributeHandler::class)->handle(new AddAttribute("لون {$n}", "Colour {$n}", 'VARIANT'));

        return ['attribute' => $attribute, 'value' => app(AddAttributeValueHandler::class)->handle(new AddAttributeValue($attribute, "أزرق {$n}", "Blue {$n}"))];
    });
    $brand = catalogListBrowserBrand($n, 'Card');
    $label = Fx::asSystem(fn (): string => app(AddLabelHandler::class)->handle(new AddLabel("شارة {$n}", "Card {$n}", 'blue')));
    $terms = ['blocks' => [['type' => 'paragraph', 'runs' => [['text' => 'Terms']]]]];
    $warranty = Fx::asSystem(fn (): string => app(AddWarrantyHandler::class)->handle(new AddWarranty("ضمان {$n}", "Card {$n}", $terms, $terms, 12)));
    $page = catalogListBrowser([P::SEARCH_WORD_MANAGE, P::ATTRIBUTE_MANAGE, P::BRAND_MANAGE, P::LABEL_MANAGE, P::WARRANTY_MANAGE], $locale);
    // Signed in at desktop size first: a phone-sized sign-in types before React takes the form over
    // (lesson 118).
    $page->resize(375, 812);

    foreach ([
        '/admin/search-words' => ["pair-card-{$pair}", "pair-{$pair}"],
        "/admin/attributes/{$attribute}" => ["value-card-{$value}", "value-{$value}"],
        '/admin/attributes' => ["attribute-card-{$attribute}", "attribute-{$attribute}"],
        '/admin/brands' => ["brand-card-{$brand}", "brand-{$brand}"],
        '/admin/labels' => ["label-card-{$label}", "label-{$label}"],
        '/admin/warranties' => ["warranty-card-{$warranty}", "warranty-{$warranty}"],
    ] as $address => [$card, $row]) {
        $page->navigate($address, BROWSER_PAGE_LOAD);

        expect(browserSoon($page, "document.documentElement.lang === '{$locale}'"))->toBeTrue()
            ->and(browserRowIsCard($page, '[data-test="'.$card.'"]', '[data-test="'.$row.'"]'))->toBeTrue("{$locale}: {$address} draws no card for {$card}")
            ->and(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue("{$locale}: {$address} scrolls sideways");
    }

    $page->assertNoJavaScriptErrors();
})->with(['ar', 'en']);
