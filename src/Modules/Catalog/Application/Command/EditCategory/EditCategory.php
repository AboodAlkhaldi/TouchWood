<?php

declare(strict_types=1);

namespace Modules\Catalog\Application\Command\EditCategory;

use Modules\Catalog\Application\Lists\BannerFields;

/**
 * A category's names, slugs and photo (catalog.md §1.5), sent whole. Where it sits is MoveCategory.
 */
final readonly class EditCategory
{
    public function __construct(
        public string $categoryId,
        public string $nameAr,
        public string $nameEn,
        public ?string $slugAr = null,
        public ?string $slugEn = null,
        public ?string $imageMediaId = null,
        /** The line under its shop page's heading (shop-design.md §10.5): each optional; null for both keeps them. */
        public ?string $descriptionAr = null,
        public ?string $descriptionEn = null,
        public bool $withDescription = false,
        /** Its banner (changes-2026-12.md §5), sent whole; null keeps it. */
        public ?BannerFields $banner = null,
    ) {}
}
