<?php

declare(strict_types=1);

use Modules\Catalog\Domain\Exception\InvalidCatalogAttribute;
use Modules\Catalog\Domain\ValueObject\CategoryBanner;

/*
| A category's banner (changes-2026-12.md §5, catalog.md amendment 50): none, a photo, or finished artwork per language - never
| both forms. What a form sent keeps the form its tick chooses.
*/

it('keeps the form the tick chooses and drops the other form\'s files', function () {
    $photo = CategoryBanner::of(false, 'photo', 'ar-art', 'en-art');
    $artwork = CategoryBanner::of(true, 'photo', 'ar-art', 'en-art');

    expect($photo?->hasWords)->toBeFalse()
        ->and([$photo?->photoMediaId, $photo?->artArMediaId, $photo?->artEnMediaId])->toBe(['photo', null, null])
        ->and($artwork?->hasWords)->toBeTrue()
        ->and([$artwork?->photoMediaId, $artwork?->artArMediaId, $artwork?->artEnMediaId])->toBe([null, 'ar-art', 'en-art']);
});

it('is no banner when the chosen form has no file', function () {
    expect(CategoryBanner::of(false, null, 'ar-art', 'en-art'))->toBeNull()
        ->and(CategoryBanner::of(false, null, null, null))->toBeNull();
});

it('refuses the artwork form with no artwork, so a photo it replaces is never lost unseen', function () {
    expect(fn () => CategoryBanner::of(true, 'photo', null, null))->toThrow(InvalidCatalogAttribute::class, 'banner_art_ar_media_id');
});

it('refuses artwork for one language only, naming the missing one', function (?string $ar, ?string $en, string $missing) {
    expect(fn () => CategoryBanner::of(true, null, $ar, $en))->toThrow(InvalidCatalogAttribute::class, $missing);
})->with([
    'no Arabic' => [null, 'en-art', 'banner_art_ar_media_id'],
    'no English' => ['ar-art', null, 'banner_art_en_media_id'],
]);

it('lists every file it shows', function () {
    expect(CategoryBanner::photo('a')->mediaIds())->toBe(['a'])
        ->and(CategoryBanner::artwork('b', 'c')->mediaIds())->toBe(['b', 'c'])
        ->and(CategoryBanner::reconstitute(false, null, null, null))->toBeNull();
});
