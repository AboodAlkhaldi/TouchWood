<?php

declare(strict_types=1);

namespace Modules\Catalog\Application\Lists;

use Modules\Catalog\Domain\Exception\InvalidCatalogAttribute;
use Modules\Catalog\Domain\ValueObject\CatalogText;
use Modules\Catalog\Domain\ValueObject\CategoryBanner;

/**
 * What a category's banner and the store's default share (changes-2026-12.md §5): every file a public image of the media
 * library, the line one line of 120 characters at most, Latin digits.
 */
final readonly class BannerInput
{
    public function __construct(
        private CatalogImages $images,
    ) {}

    /**
     * @return array{0: CategoryBanner|null, 1: string|null, 2: string|null} the banner, its line in Arabic, its line in English
     *
     * @throws InvalidCatalogAttribute
     */
    public function of(BannerFields $fields): array
    {
        $banner = CategoryBanner::of(
            $fields->hasWords,
            $this->images->check('banner_photo_media_id', $fields->hasWords ? null : $fields->photoMediaId),
            $this->images->check('banner_art_ar_media_id', $fields->hasWords ? $fields->artArMediaId : null),
            $this->images->check('banner_art_en_media_id', $fields->hasWords ? $fields->artEnMediaId : null),
        );

        return [
            $banner,
            $banner?->photoMediaId === null ? null : CatalogText::optionalLine('banner_line_ar', $fields->lineAr, CategoryBanner::LINE_MAX),
            $banner?->photoMediaId === null ? null : CatalogText::optionalLine('banner_line_en', $fields->lineEn, CategoryBanner::LINE_MAX),
        ];
    }
}
