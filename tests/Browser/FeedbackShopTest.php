<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Catalog\Application\Command\MarkNotAvailableNow\MarkNotAvailableNow;
use Modules\Catalog\Application\Command\MarkNotAvailableNow\MarkNotAvailableNowHandler;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;
use Tests\Modules\Catalog\Support\CatalogProducts;
use Tests\Modules\Feedback\Support\FeedbackFixtures as Fb;
use Tests\Modules\Inventory\Support\InventoryFixtures as Ix;

use function Pest\Laravel\seed;

/*
| Feedback in the shop, in a real browser (feedback.md §4.1 F5, F6, F8). The feature tests beside these
| prove what the pages are handed and what the writes do; these prove a shopper can use them: the
| reviews narrowed to one star from its bar, a review written and a question asked from their dialogs,
| the Save heart, and the product page and the account's pages at a phone's width with nothing
| scrolling sideways.
|
| Deliberately no RefreshDatabase, as the other browser tests: every row here is new, from the clock.
*/

beforeEach(function () {
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
    CatalogProducts::numberFrom((int) substr((string) hrtime(true), -8));
});

function feedbackShopSlug(string $productId): string
{
    return (string) DB::table('catalog.product_slugs')->where('product_id', $productId)->where('locale', 'en')->where('is_current', true)->value('slug');
}

/** A customer, signed in to the shop in a real browser. */
function feedbackShopCustomer(string $customerId): mixed
{
    $email = (string) DB::table('access.customers')->where('id', $customerId)->value('email');

    $page = visit('/sa/en/sign-in')
        ->type('#email', $email)
        ->type('#password', Fx::CUSTOMER_PASSWORD)
        ->click('button[type="submit"]');

    expect(browserUntil($page, "location.pathname === '/sa/en'"))->toBeTrue();

    return $page;
}

function feedbackShopWide(mixed $page): string
{
    return (string) $page->script('document.documentElement.scrollWidth > document.documentElement.clientWidth ? String(document.documentElement.scrollWidth) : ""');
}

it('narrows the reviews to one star from its bar, and sends a guest who presses Save to sign in', function () {
    ['product' => $product, 'variants' => [$sixty, $eighty]] = Fb::sold();
    $approved = ['status' => 'APPROVED', 'moderated_by' => Fx::staff(), 'moderated_at' => CarbonImmutable::now()];
    Fb::reviewRow($product, $sixty, Fx::customer(strtolower((string) Str::ulid()).'@example.test'), [...$approved, 'rating' => 5, 'body' => 'Five stars, quiet.']);
    Fb::reviewRow($product, $eighty, Fx::customer(strtolower((string) Str::ulid()).'@example.test'), [...$approved, 'rating' => 2, 'body' => 'Two stars, loud.']);

    $page = visit('/sa/en/products/'.feedbackShopSlug($product))
        ->assertSee('Reviews')
        ->assertSee('Five stars, quiet.')
        ->assertSee('Two stars, loud.')
        ->click('[data-test="star-2"]');

    expect(browserUntil($page, "location.search.includes('filter')"))->toBeTrue();
    $page->assertSee('Two stars, loud.')->assertDontSee('Five stars, quiet.');

    $page->click('[data-test="save-heart"]');
    expect(browserUntil($page, "location.pathname === '/sa/en/sign-in'"))->toBeTrue();
});

it('writes a review, asks a question and saves the product, then shows it all in the account, at a phone\'s width', function () {
    ['product' => $product, 'variants' => [$sixty]] = Fb::sold();
    $customer = Fx::customer(strtolower((string) Str::ulid()).'@example.test');
    Fb::delivered($customer, $product, $sixty);
    $page = feedbackShopCustomer($customer);
    $page->resize(375, 812);

    $page->navigate('/sa/en/products/'.feedbackShopSlug($product), BROWSER_PAGE_LOAD)
        ->click('[data-test="write-review"]')
        ->click('[data-test="rate-4"]')
        ->type('#review-body', 'Solid and quiet.')
        ->click('[data-test="submit-review"]');
    expect(browserUntil($page, "document.body.innerText.includes('You\\'ve reviewed this product. Thanks for sharing!')"))->toBeTrue();

    $page->click('[data-test="ask-question"]')
        ->type('#question-body', 'Does it fit a 60 cm cabinet?')
        ->click('[data-test="submit-question"]');
    expect(browserUntil($page, "document.body.innerText.includes('We\\'ll answer here')"))->toBeTrue();

    // On a phone the heart is over the photo (shop-design.md §6.6, P22); the buy row's is a computer's.
    $page->click('[data-test="gallery-heart"]');
    expect(browserUntil($page, "document.querySelector('[data-test=\"gallery-heart\"]')?.getAttribute('aria-pressed') === 'true'"))->toBeTrue()
        ->and(feedbackShopWide($page))->toBe('', 'the product page scrolls sideways');

    // The heart on the product's card, in its brand's list (feedback.md §4.1 F7): saved already; pressed off and on.
    $brand = (string) DB::table('catalog.brand_slugs')->where('brand_id', DB::table('catalog.products')->where('id', $product)->value('brand_id'))->where('locale', 'en')->where('is_current', true)->value('slug');
    $heart = "document.querySelector('[data-test=\"card-heart\"]')?.getAttribute('aria-pressed')";
    $page->navigate("/sa/en/brands/{$brand}", BROWSER_PAGE_LOAD);
    expect(browserUntil($page, "{$heart} === 'true'"))->toBeTrue();
    $page->click('[data-test="card-heart"]');
    expect(browserUntil($page, "{$heart} === 'false'"))->toBeTrue()
        ->and(DB::table('feedback.wishlist_items')->where('customer_id', $customer)->exists())->toBeFalse();
    $page->click('[data-test="card-heart"]');
    expect(browserUntil($page, "{$heart} === 'true'"))->toBeTrue()
        ->and(feedbackShopWide($page))->toBe('', 'the brand page scrolls sideways');

    foreach (['/sa/en/account/reviews' => 'Solid and quiet.', '/sa/en/account/questions' => 'Does it fit a 60 cm cabinet?', '/sa/en/account/wishlist' => null] as $uri => $text) {
        $page->navigate($uri, BROWSER_PAGE_LOAD);

        // The wishlist is tiles now (flags-2026-11.md S2.2): the shop card's price on the tile, the whole tile its
        // product's link (the middle of the photo answers to the name's link), Remove an icon button named by its words.
        if ($text === null) {
            expect(browserSoon($page, "document.querySelector('[data-test=\"wishlist-item\"] [data-test=\"remove\"]')?.getAttribute('aria-label')?.startsWith('Remove') === true"))->toBeTrue()
                ->and(browserSoon($page, "document.querySelector('[data-test=\"wishlist-item\"] [data-test=\"card-price\"]') !== null"))->toBeTrue('the tile shows no price')
                ->and((bool) $page->script("(() => { const r = document.querySelector('[data-test=\"wishlist-photo\"]')?.getBoundingClientRect(); return r ? document.elementFromPoint(r.x + r.width / 2, r.y + r.height / 2)?.closest('a')?.dataset.test === 'wishlist-link' : false; })()"))->toBeTrue('the photo does not open the product');
        } else {
            $page->assertSee($text);
        }

        expect(feedbackShopWide($page))->toBe('', "{$uri} scrolls sideways");
    }

    // The tile opens its product.
    $page->click('[data-test="wishlist-link"]');
    expect(browserUntil($page, "location.pathname === '/sa/en/products/".feedbackShopSlug($product)."'"))->toBeTrue();

    // In Arabic, right to left with its price, no sideways scroll; Remove takes the tile off and stays on the page.
    $page->navigate('/sa/ar/account/wishlist', BROWSER_PAGE_LOAD);
    expect(browserSoon($page, "document.documentElement.dir === 'rtl' && document.querySelector('[data-test=\"wishlist-item\"] [data-test=\"card-price\"]') !== null"))->toBeTrue()
        ->and(feedbackShopWide($page))->toBe('', 'the Arabic wishlist scrolls sideways');
    $page->click('[data-test="wishlist-item"] [data-test="remove"]');
    expect(browserUntil($page, "document.querySelector('[data-test=\"wishlist-item\"]') === null"))->toBeTrue()
        ->and((string) $page->script('location.pathname'))->toBe('/sa/ar/account/wishlist')
        ->and(DB::table('feedback.wishlist_items')->where('customer_id', $customer)->exists())->toBeFalse();
});

it('offers Write a Review and Ask a Question on a page only sold out, with no Add to Cart', function () {
    ['product' => $product, 'variants' => $sizes] = Fb::sold();
    $customer = Fx::customer(strtolower((string) Str::ulid()).'@example.test');
    Fb::delivered($customer, $product, $sizes[0]);
    Ix::count('sa', array_fill_keys($sizes, 0));
    $page = feedbackShopCustomer($customer);
    $page->resize(375, 812);

    $page->navigate('/sa/en/products/'.feedbackShopSlug($product), BROWSER_PAGE_LOAD)
        ->assertPresent('[data-test="not-available"]')
        ->assertPresent('[data-test="write-review"]')
        ->assertPresent('[data-test="ask-question"]')
        ->assertMissing('[data-test="add-to-cart"]');

    $page->click('[data-test="write-review"]')
        ->click('[data-test="rate-4"]')
        ->type('#review-body', 'Solid and quiet.')
        ->click('[data-test="submit-review"]');
    expect(browserUntil($page, "document.body.innerText.includes('You\\'ve reviewed this product. Thanks for sharing!')"))->toBeTrue()
        ->and(feedbackShopWide($page))->toBe('', 'the product page scrolls sideways');
});

it('keeps the Save heart on a page that is not available now, saved as it was', function () {
    ['product' => $product] = Fb::sold();
    $customer = Fx::customer(strtolower((string) Str::ulid()).'@example.test');
    DB::table('feedback.wishlist_items')->insert(['customer_id' => $customer, 'product_id' => $product, 'store_id' => Fx::storeId('sa'), 'saved_at' => CarbonImmutable::now()]);
    Fx::asSystem(fn () => app(MarkNotAvailableNowHandler::class)->handle(new MarkNotAvailableNow(Fx::storeId('sa'), $product)));
    $page = feedbackShopCustomer($customer);

    $page->navigate('/sa/en/products/'.feedbackShopSlug($product), BROWSER_PAGE_LOAD)
        ->assertPresent('[data-test="not-available"]')
        ->assertDontSee('Reviews');

    expect((string) $page->script("document.querySelector('[data-test=\"save-heart\"]')?.getAttribute('aria-pressed')"))->toBe('true');
    $page->click('[data-test="save-heart"]');
    expect(browserUntil($page, "document.querySelector('[data-test=\"save-heart\"]')?.getAttribute('aria-pressed') === 'false'"))->toBeTrue()
        ->and(DB::table('feedback.wishlist_items')->where('customer_id', $customer)->exists())->toBeFalse();
});
