<?php

declare(strict_types=1);

use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Application\Command\ChooseInStore\ChooseInStore;
use Modules\Catalog\Application\Command\ChooseInStore\ChooseInStoreHandler;
use Modules\Catalog\Public\Contracts\ShopCategoryTiles;
use Shared\Domain\ValueObject\StoreId;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Catalog\Support\CatalogProducts as Px;
use Tests\Modules\Content\Support\ContentFixtures as Cx;

use function Pest\Laravel\seed;

/*
| Amendment 51 (changes-2026-12.md §2.3, owner 2026-12-17): chosen categories as tiles for Content's partner page - in
| the order asked, as the shopper's menu offers them (one the menu does not hold left out), each with its name, its
| address and its photo's sizes, in one query of its own: the photos' addresses, the categories coming from the menu's
| cached copy.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
});

/** A category of products on sale in the store. */
function chosenTilesCategory(string $name, string $store = 'sa'): string
{
    $category = Px::category($name);
    $p = Px::ready(['60 cm'], $category);
    Fx::asSystem(fn () => app(ChooseInStoreHandler::class)->handle(new ChooseInStore(Fx::storeId($store), $p['product'], true)));
    Px::onSale($store, $p['product']);

    return $category;
}

it('gives the categories asked, in that order, as the menu offers them, each with its photo, in one query', function () {
    $kitchens = chosenTilesCategory('Kitchens');
    $doors = chosenTilesCategory('Doors');
    $empty = Px::category('Empty');
    $off = chosenTilesCategory('Closed');
    DB::table('catalog.categories')->where('id', $doors)->update(['image_media_id' => Cx::image()]);
    Fx::asSystem(fn () => DB::table('catalog.categories')->where('id', $off)->update(['is_active' => false]));
    $store = StoreId::fromString(Fx::storeId('sa'));
    $tiles = app(ShopCategoryTiles::class);
    $slug = static fn (string $id): string => (string) DB::table('catalog.category_slugs')->where('category_id', $id)->where('locale', 'en')->where('is_current', true)->value('slug');

    $read = $tiles->chosen($store, 'en', [$doors, $empty, $kitchens, $off]);

    expect(array_column($read, 'slug'))->toBe([$slug($doors), $slug($kitchens)])
        ->and($read[0]['photo'])->not->toBeNull()
        ->and($read[1]['photo'])->toBeNull()
        ->and($tiles->chosen($store, 'en', []))->toBe([]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $tiles->chosen($store, 'en', [$doors, $kitchens]);
    DB::disableQueryLog();

    // Warm, the menu is the cache's copy: no query of Catalog's tables, one of the photos' addresses (the cache's own reads
    // aside - a page's frame has made them already, ShopPagesTest's counts).
    $queries = array_map(static fn (array $query): string => (string) $query['query'], DB::getQueryLog());

    expect(array_values(array_filter($queries, static fn (string $sql): bool => ! str_contains($sql, '"cache"'))))->toBe(['select * from "platform"."media" where "id" in (?)']);
});
