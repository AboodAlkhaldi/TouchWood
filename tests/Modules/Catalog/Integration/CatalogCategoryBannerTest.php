<?php

declare(strict_types=1);

use Database\Seeders\CatalogSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Application\CatalogPermissions;
use Modules\Catalog\Application\Command\EditCategory\EditCategory;
use Modules\Catalog\Application\Command\EditCategory\EditCategoryHandler;
use Modules\Catalog\Application\Command\SetStoreCategoryBanner\SetStoreCategoryBanner;
use Modules\Catalog\Application\Command\SetStoreCategoryBanner\SetStoreCategoryBannerHandler;
use Modules\Catalog\Application\Lists\BannerFields;
use Modules\Catalog\Application\Query\Shop\ShopCatalog;
use Modules\Catalog\Domain\Exception\InvalidCatalogAttribute;
use Modules\Catalog\Domain\Repository\CategoryRepository;
use Modules\Catalog\Domain\ValueObject\CategoryBanner;
use Modules\Platform\Application\Command\DeleteMedia\DeleteMedia;
use Modules\Platform\Application\Command\DeleteMedia\DeleteMediaHandler;
use Modules\Platform\Public\PlatformPermissions;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\StoreId;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Catalog\Support\CatalogFixtures as Cx;
use Tests\Modules\Catalog\Support\CatalogProducts as Px;

use function Pest\Laravel\seed;

/*
| A category's banner and a store's default one (changes-2026-12.md §5, catalog.md amendment 50): kept whole in one of two forms, the
| database refusing any mix; the shop reads its own, else the nearest parent's, else the store's; a file the library
| deletes takes the banner that showed it.
*/

uses(RefreshDatabase::class);

beforeEach(function () {
    seed(PlatformSeeder::class);
    seed(CatalogSeeder::class);
    Storage::fake('local');
});

function categoryBannerEdit(string $id, BannerFields $banner): void
{
    $row = DB::table('catalog.categories')->where('id', $id)->first() ?? throw new LogicException('No category.');
    Fx::asSystem(fn () => app(EditCategoryHandler::class)->handle(new EditCategory($id, (string) $row->name_ar, (string) $row->name_en, imageMediaId: $row->image_media_id, banner: $banner)));
}

function categoryBannerStore(): string
{
    return (string) DB::table('platform.stores')->where('code', 'sa')->value('id');
}

it('keeps a photo banner with its lines, and artwork banner with none, and takes it away', function () {
    $id = Px::category('Kitchens');
    $photo = Cx::media();
    [$ar, $en] = [Cx::media(), Cx::media()];

    categoryBannerEdit($id, new BannerFields(false, $photo, null, null, ' مطابخ  عصرية ', 'Modern kitchens'));
    $row = (array) DB::table('catalog.categories')->where('id', $id)->first(['banner_photo_media_id', 'banner_has_words', 'banner_art_ar_media_id', 'banner_line_ar', 'banner_line_en']);

    expect($row)->toBe(['banner_photo_media_id' => $photo, 'banner_has_words' => false, 'banner_art_ar_media_id' => null, 'banner_line_ar' => 'مطابخ  عصرية', 'banner_line_en' => 'Modern kitchens'])
        ->and(app(CategoryRepository::class)->byId($id)?->banner())->toEqual(CategoryBanner::photo($photo));

    // Ticked: artwork, and the line goes - it belongs to the photo form.
    categoryBannerEdit($id, new BannerFields(true, $photo, $ar, $en, 'x', 'y'));
    $row = (array) DB::table('catalog.categories')->where('id', $id)->first(['banner_photo_media_id', 'banner_has_words', 'banner_art_ar_media_id', 'banner_art_en_media_id', 'banner_line_ar', 'banner_line_en']);

    expect($row)->toBe(['banner_photo_media_id' => null, 'banner_has_words' => true, 'banner_art_ar_media_id' => $ar, 'banner_art_en_media_id' => $en, 'banner_line_ar' => null, 'banner_line_en' => null]);

    categoryBannerEdit($id, new BannerFields);
    expect(DB::table('catalog.categories')->where('id', $id)->first(['banner_photo_media_id', 'banner_art_ar_media_id', 'banner_has_words']))->toEqual((object) ['banner_photo_media_id' => null, 'banner_art_ar_media_id' => null, 'banner_has_words' => false])
        ->and(Fx::audits('catalog.category.edited', $id))->toBe(3);
});

it('keeps the banner when a form sends none, and refuses a file that is not a public image, a long line, and one language\'s artwork', function () {
    $id = Px::category('Kitchens');
    $photo = Cx::media();
    categoryBannerEdit($id, new BannerFields(false, $photo));
    $row = DB::table('catalog.categories')->where('id', $id)->first() ?? throw new LogicException('No category.');
    Fx::asSystem(fn () => app(EditCategoryHandler::class)->handle(new EditCategory($id, (string) $row->name_ar, 'Kitchens renamed')));

    expect(DB::table('catalog.categories')->where('id', $id)->value('banner_photo_media_id'))->toBe($photo)
        ->and(fn () => categoryBannerEdit($id, new BannerFields(false, Cx::media('PRIVATE'))))->toThrow(InvalidCatalogAttribute::class, 'banner_photo_media_id')
        ->and(fn () => categoryBannerEdit($id, new BannerFields(false, $photo, null, null, str_repeat('a', 121))))->toThrow(InvalidCatalogAttribute::class, 'banner_line_ar')
        ->and(fn () => categoryBannerEdit($id, new BannerFields(true, null, Cx::media())))->toThrow(InvalidCatalogAttribute::class, 'banner_art_en_media_id')
        // Ticked with no artwork: refused, so the photo banner is never lost unseen.
        ->and(fn () => categoryBannerEdit($id, new BannerFields(true, $photo)))->toThrow(InvalidCatalogAttribute::class, 'banner_art_ar_media_id')
        ->and(DB::table('catalog.categories')->where('id', $id)->value('banner_photo_media_id'))->toBe($photo);
});

it('refuses, in the database, a banner that mixes the forms', function (array $columns) {
    $id = Px::category('Kitchens');
    $media = Cx::media();
    $set = array_map(static fn (mixed $value): mixed => $value === 'media' ? $media : $value, $columns);

    expect(fn () => DB::table('catalog.categories')->where('id', $id)->update($set))->toThrow(QueryException::class);
})->with([
    'ticked with a photo' => [['banner_has_words' => true, 'banner_photo_media_id' => 'media']],
    'ticked with one artwork' => [['banner_has_words' => true, 'banner_art_ar_media_id' => 'media']],
    'unticked with artwork' => [['banner_art_ar_media_id' => 'media', 'banner_art_en_media_id' => 'media']],
    'a photo and artwork' => [['banner_photo_media_id' => 'media', 'banner_art_ar_media_id' => 'media']],
    'a line with no photo' => [['banner_line_en' => 'Words']],
]);

it('refuses, in the database, a default banner that is not one complete form', function (array $columns) {
    $media = Cx::media();
    $row = ['store_id' => categoryBannerStore(), 'banner_has_words' => false, 'banner_photo_media_id' => null, 'banner_art_ar_media_id' => null, 'banner_art_en_media_id' => null];
    $set = array_map(static fn (mixed $value): mixed => $value === 'media' ? $media : $value, [...$row, ...$columns]);

    expect(fn () => DB::table('catalog.store_category_banners')->insert($set))->toThrow(QueryException::class);
})->with([
    'nothing' => [[]],
    'ticked with a photo' => [['banner_has_words' => true, 'banner_photo_media_id' => 'media']],
    'one artwork' => [['banner_has_words' => true, 'banner_art_ar_media_id' => 'media']],
    'both forms' => [['banner_photo_media_id' => 'media', 'banner_art_ar_media_id' => 'media', 'banner_art_en_media_id' => 'media']],
]);

it('answers the category\'s own banner, else the nearest above it, else the store\'s, else none', function () {
    $top = Px::category('Kitchens');
    $middle = Px::category('Drawers', $top);
    $leaf = Px::category('Runners', $middle);
    $store = StoreId::fromString(categoryBannerStore());
    $shop = app(ShopCatalog::class);
    $banner = static fn (array $ids): ?string => ShopCatalog::nearest($shop->banners($store), array_values($ids))['photo'] ?? null;
    $ids = [$top, $middle, $leaf];
    [$topPhoto, $middlePhoto, $leafPhoto, $defaultPhoto] = [Cx::media(), Cx::media(), Cx::media(), Cx::media()];

    expect($banner($ids))->toBeNull();

    Fx::asSystem(fn () => app(SetStoreCategoryBannerHandler::class)->handle(new SetStoreCategoryBanner($store->value, new BannerFields(false, $defaultPhoto))));
    expect($banner($ids))->toBe($defaultPhoto);

    categoryBannerEdit($top, new BannerFields(false, $topPhoto));
    expect($banner($ids))->toBe($topPhoto)->and($banner([$middle]))->toBe($defaultPhoto);

    categoryBannerEdit($middle, new BannerFields(false, $middlePhoto));
    expect($banner($ids))->toBe($middlePhoto)->and($banner([$top]))->toBe($topPhoto);

    categoryBannerEdit($leaf, new BannerFields(false, $leafPhoto, null, null, null, 'Leaf line'));
    expect(ShopCatalog::nearest($shop->banners($store), $ids))->toMatchArray(['owner' => $leaf, 'photo' => $leafPhoto, 'line_en' => 'Leaf line']);
});

it('sets, changes and clears a store\'s default banner under the job with All stores, and audits it', function () {
    $store = categoryBannerStore();
    [$first, $second] = [Cx::media(), Cx::media()];
    Cx::actAsStaffWith([CatalogPermissions::CATEGORY_MANAGE]);
    $set = static fn (BannerFields $banner) => app(SetStoreCategoryBannerHandler::class)->handle(new SetStoreCategoryBanner($store, $banner));

    $set(new BannerFields(false, $first));
    $set(new BannerFields(false, $first));
    expect(DB::table('catalog.store_category_banners')->where('store_id', $store)->value('banner_photo_media_id'))->toBe($first)
        ->and(Fx::audits('catalog.category.default_banner_set', $store))->toBe(1);

    $set(new BannerFields(true, null, $first, $second));
    expect((array) DB::table('catalog.store_category_banners')->where('store_id', $store)->first(['banner_has_words', 'banner_photo_media_id', 'banner_art_en_media_id']))->toBe(['banner_has_words' => true, 'banner_photo_media_id' => null, 'banner_art_en_media_id' => $second]);

    $set(new BannerFields);
    expect(DB::table('catalog.store_category_banners')->count())->toBe(0)
        ->and(Fx::audits('catalog.category.default_banner_set', $store))->toBe(3);

    // The files come from the category upload, which takes All stores: a manager of one store is refused.
    Cx::actAsStaffWith([CatalogPermissions::CATEGORY_MANAGE], ['sa']);
    expect(fn () => $set(new BannerFields(false, $first)))->toThrow(Unauthorized::class);

    Cx::actAsStaffWith([CatalogPermissions::CATEGORY_RANK], ['sa']);
    expect(fn () => $set(new BannerFields(false, $first)))->toThrow(Unauthorized::class);
});

it('takes the banner that showed a deleted file, a category\'s and a store\'s, each audited', function () {
    Cx::actAsStaffWith([CatalogPermissions::CATEGORY_MANAGE, PlatformPermissions::MEDIA_DELETE]);
    $id = Px::category('Kitchens');
    $other = Px::category('Sinks');
    $store = categoryBannerStore();
    [$shared, $kept] = [Cx::media(), Cx::media()];
    categoryBannerEdit($id, new BannerFields(true, null, $shared, $kept));
    categoryBannerEdit($other, new BannerFields(false, $kept, null, null, 'Line'));
    app(SetStoreCategoryBannerHandler::class)->handle(new SetStoreCategoryBanner($store, new BannerFields(false, $shared)));

    app(DeleteMediaHandler::class)->handle(new DeleteMedia($shared));

    expect(DB::table('platform.media')->where('id', $shared)->exists())->toBeFalse()
        ->and(DB::table('catalog.categories')->where('id', $id)->first(['banner_art_ar_media_id', 'banner_art_en_media_id', 'banner_has_words']))->toEqual((object) ['banner_art_ar_media_id' => null, 'banner_art_en_media_id' => null, 'banner_has_words' => false])
        ->and(DB::table('catalog.store_category_banners')->count())->toBe(0)
        ->and(DB::table('catalog.categories')->where('id', $other)->value('banner_photo_media_id'))->toBe($kept)
        ->and(Fx::audits('catalog.category.banner_detached', $id))->toBe(1)
        ->and(Fx::audits('catalog.category.default_banner_detached', $store))->toBe(1);
});

it('refuses the delete of a banner file to someone who may not manage the categories', function () {
    $id = Px::category('Kitchens');
    $photo = Cx::media();
    categoryBannerEdit($id, new BannerFields(false, $photo));
    Cx::actAsStaffWith([PlatformPermissions::MEDIA_DELETE]);

    expect(fn () => app(DeleteMediaHandler::class)->handle(new DeleteMedia($photo)))->toThrow(Unauthorized::class)
        ->and(DB::table('catalog.categories')->where('id', $id)->value('banner_photo_media_id'))->toBe($photo);
});
