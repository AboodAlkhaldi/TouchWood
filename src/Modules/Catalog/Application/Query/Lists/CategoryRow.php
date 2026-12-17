<?php

declare(strict_types=1);

namespace Modules\Catalog\Application\Query\Lists;

use Modules\Catalog\Domain\ValueObject\CategoryBanner;

/**
 * A category as the categories screen reads it (catalog.md §1.5, §4.4 S2): its own products only —
 * the screen adds what sits below it — and its place in one store's menu, the base store's beside it,
 * and who sees it in that store (amendment 14): a store that never switched it shows it to both.
 */
final readonly class CategoryRow
{
    public function __construct(
        public string $id,
        public ?string $parentId,
        public string $nameAr,
        public string $nameEn,
        public ?string $slugAr,
        public ?string $slugEn,
        public bool $active,
        public bool $deactivatedWithParent,
        public ?string $imageMediaId,
        public int $products,
        public ?int $storeRank,
        public ?int $baseRank,
        public bool $forIndividuals = true,
        public bool $forCompanies = true,
        public ?string $descriptionAr = null,
        public ?string $descriptionEn = null,
        /** Its banner and the line under the slogan (changes-2026-12.md §5). */
        public ?CategoryBanner $banner = null,
        public ?string $bannerLineAr = null,
        public ?string $bannerLineEn = null,
    ) {}
}
