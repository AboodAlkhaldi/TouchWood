<?php

declare(strict_types=1);

use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Application\Command\UploadImport\UploadImport;
use Modules\Catalog\Application\Command\UploadImport\UploadImportHandler;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;
use Tests\Modules\Catalog\Support\CatalogImports as Ix;
use Tests\Modules\Catalog\Support\CatalogProducts as Px;

use function Pest\Laravel\seed;

/*
| Catalog's products import, in a real browser (catalog.md §4.4 S11).
|
| The feature tests beside them prove what each part is handed and what the server does with what it
| sends. These prove the Super Admin can use them: a name the catalog lacks refused from its row, the
| products brought in once nothing waits, the parts moved between by their tabs; and every page of
| the import - the files, its parts, the guide - right to left in Arabic at a phone's width.
|
| No RefreshDatabase, for the reason written at the top of StaffScreensTest: every name and code here
| is made unique from the clock, as the rows stay. A file is not chosen here - the plugin's server
| receives no file (lesson 117); the import is made through its use case, and the feature tests
| upload them.
*/

beforeEach(function () {
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    // Bringing in puts a product with no brand on the default one, which this seed makes.
    seed(CatalogSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
});

/** The Super Admin, signed in through the panel's door. */
function catalogImportBrowser(string $locale = 'en'): mixed
{
    $staffId = Fx::staff(superAdmin: true);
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
function catalogImportBrowserSoon(mixed $page, Closure $read, Closure $holds): mixed
{
    $value = $read();

    for ($tries = 0; $tries < 50 && ! $holds($value); $tries++) {
        $page->wait(0.1);
        $value = $read();
    }

    return $value;
}

/**
 * A products file of one product naming a brand the catalog lacks, made through its use case.
 *
 * @return array{import: string, n: string}
 */
function catalogImportBrowserFile(): array
{
    $n = substr((string) hrtime(true), -12);
    $json = json_encode(['format' => 'touchwood-products/1', 'products' => [[
        'name' => ['ar' => "منتج {$n}", 'en' => "Product {$n}"],
        'brand' => "Nobody {$n}",
        'variants' => [['code' => substr($n, -9)]],
    ]]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $path = (string) tempnam(sys_get_temp_dir(), 'tw-');
    file_put_contents($path, $json);
    $import = Fx::asSystem(fn (): string => app(UploadImportHandler::class)->handle(new UploadImport($path, "products {$n}.json")));
    @unlink($path);

    return ['import' => $import, 'n' => $n];
}

/** An import of one product whose code a ready product of the catalog keeps, so its codes part has a row to decide. */
function catalogImportBrowserCodes(): string
{
    Px::numberFrom((int) substr((string) hrtime(true), -8));
    ['variants' => [$variant]] = Px::ready();
    $code = (string) DB::table('catalog.variants')->where('id', $variant)->value('code');
    $path = (string) tempnam(sys_get_temp_dir(), 'tw-');
    file_put_contents($path, Ix::json([Ix::product($code)]));
    $import = Fx::asSystem(fn (): string => app(UploadImportHandler::class)->handle(new UploadImport($path, "codes {$code}.json")));
    @unlink($path);

    return $import;
}

it('refuses a name from its row, brings the products in once nothing waits, and moves between the parts', function () {
    ['import' => $import] = catalogImportBrowserFile();
    $nameId = (string) DB::table('catalog.import_names')->where('import_id', $import)->value('id');
    $page = catalogImportBrowser();
    $page->navigate("/admin/imports/{$import}", BROWSER_PAGE_LOAD);

    expect(browserUntil($page, "document.querySelector('[data-test=\"waiting\"]') !== null"))->toBeTrue();

    $page->click("[data-test=\"name-{$nameId}\"] [data-test=\"refuse\"]")
        ->click('[data-test="confirm-refuse"]');

    expect(catalogImportBrowserSoon($page, fn (): mixed => DB::table('catalog.import_names')->where('id', $nameId)->value('decision'), fn ($found): bool => $found === 'REFUSE'))->toBe('REFUSE')
        ->and(browserUntil($page, "document.querySelector('[data-test=\"waiting\"]') === null"))->toBeTrue();

    $page->click('[data-test="bring-in"]');

    expect(catalogImportBrowserSoon($page, fn (): mixed => DB::table('catalog.imports')->where('id', $import)->value('state'), fn ($found): bool => $found === 'IN'))->toBe('IN');

    // A brand refused leaves the product on the default brand (§1.12): it comes in.
    $page->click('[data-test="part-products"]');

    expect(browserUntil($page, "window.location.search.includes('part=products') && document.querySelector('[data-test=\"product-row-1\"]')?.getAttribute('data-state') === 'IN'"))->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('reads right to left in Arabic, at a phone\'s width, with nothing wider than the screen', function () {
    ['import' => $import] = catalogImportBrowserFile();
    $nameId = (string) DB::table('catalog.import_names')->where('import_id', $import)->value('id');
    $codes = catalogImportBrowserCodes();
    $page = catalogImportBrowser('ar');
    $page->resize(375, 812);

    foreach (['/admin/imports' => "import-{$import}", "/admin/imports/{$import}" => 'names-BRAND', "/admin/imports/{$import}?part=before" => 'addresses-empty', "/admin/imports/{$import}?part=products" => 'product-row-1', '/admin/import-guide' => 'import-guide-text'] as $address => $shown) {
        // The page before has settled - loaded, and no visit of its own on the way - before the next
        // is asked for: one still arriving cut the guide's load short ("navigation … interrupted",
        // seen 2026-10-11 in a full run), and the guide, the longest page, gets the longest wait.
        expect(browserUntil($page, "document.readyState === 'complete' && (performance.getEntriesByType('navigation')[0]?.loadEventEnd ?? 1) > 0 && document.querySelector('[data-loading], #nprogress') === null"))->toBeTrue();
        $page->navigate($address, $address === '/admin/import-guide' ? ['timeout' => 10_000] : BROWSER_PAGE_LOAD);

        expect(browserUntil($page, "document.querySelector('[data-test=\"{$shown}\"]') !== null"))->toBeTrue()
            ->and($page->script('document.documentElement.dir'))->toBe('rtl')
            ->and(browserSoon($page, 'document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();
    }

    // Under 640 px the files, the names, the products before bringing in and the products each read
    // as cards and the table's row is not drawn (round 3 #15), in Arabic and in English.
    $cards = [
        '/admin/imports' => ["import-card-{$import}", "import-{$import}"],
        "/admin/imports/{$import}" => ["name-card-{$nameId}", "name-{$nameId}"],
        "/admin/imports/{$import}?part=before" => ['before-row-card-1', 'before-row-1'],
        "/admin/imports/{$import}?part=products" => ['product-row-card-1', 'product-row-1'],
        "/admin/imports/{$codes}?part=codes" => ['code-row-card-1', 'code-row-1'],
    ];

    foreach (['ar', 'en'] as $locale) {
        browserPanelLanguage($page, $locale);

        foreach ($cards as $address => [$card, $row]) {
            // The page before settled first, as above.
            expect(browserUntil($page, "document.readyState === 'complete' && (performance.getEntriesByType('navigation')[0]?.loadEventEnd ?? 1) > 0 && document.querySelector('[data-loading], #nprogress') === null"))->toBeTrue();
            $page->navigate($address, BROWSER_PAGE_LOAD);

            expect(browserSoon($page, "document.documentElement.lang === '{$locale}'"))->toBeTrue()
                ->and(browserRowIsCard($page, '[data-test="'.$card.'"]', '[data-test="'.$row.'"]'))->toBeTrue("{$locale}: {$address} draws no card for {$card}");
        }
    }

    // The table head's Select All is hidden on a phone: the same choice sits above the cards, and ticks every card.
    $page->navigate("/admin/imports/{$import}", BROWSER_PAGE_LOAD);
    expect(browserSoon($page, "document.querySelector('[data-test=\"select-all-card\"]')?.getClientRects().length > 0"))->toBeTrue();
    $page->click('[data-test="select-all-card"]');
    expect(browserSoon($page, "document.querySelector('[data-test=\"select-all-card\"]').getAttribute('data-state') === 'checked' && [...document.querySelectorAll('[data-test=\"name-cards\"] [data-test^=\"select-card-\"]')].every((box) => box.getAttribute('data-state') === 'checked')"))->toBeTrue();

    // The codes part's decision is chosen on the card itself, and saved as it is chosen.
    $page->navigate("/admin/imports/{$codes}?part=codes", BROWSER_PAGE_LOAD);
    expect(browserSoon($page, "document.querySelector('[data-test=\"decision-card\"]')?.getClientRects().length > 0"))->toBeTrue();
    chooseOption($page, '[data-test="decision-card"]', 'SKIP');
    expect(catalogImportBrowserSoon($page, fn (): mixed => DB::table('catalog.import_products')->where('import_id', $codes)->value('decision'), fn ($found): bool => $found === 'SKIP'))->toBe('SKIP');

    // A recode's new codes read on the card too, as the table's codes cell shows them (the review of #391). The
    // recode is written as the dialog saves it; the card is what is under test.
    $old = (string) DB::table('catalog.import_products')->where('import_id', $codes)->value('data->variants->0->code');
    DB::table('catalog.import_products')->where('import_id', $codes)->update(['decision' => 'RECODE', 'new_codes' => json_encode([$old => '9'.$old], JSON_THROW_ON_ERROR)]);
    $page->navigate("/admin/imports/{$codes}?part=codes", BROWSER_PAGE_LOAD);
    expect(browserSoon($page, "document.querySelector('[data-test=\"code-row-new-codes-1\"]')?.textContent.includes('{$old} → 9{$old}') === true"))->toBeTrue('the codes card does not show the new codes');

    $page->assertNoJavaScriptErrors();
});
