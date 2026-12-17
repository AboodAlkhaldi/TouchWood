<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A category on the categories screen (catalog.md §1.5, §4.4 S2): its products in it and under it,
 * and its place in the chosen store's menu — the store's own, or the base store's that stands for it
 * until the store's admins place it (amendment 5(a)) — and who sees it in that store (amendment 14).
 */
#[TypeScript]
final class CategoryData extends Data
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
        public ?string $image,
        /** In it itself — a category holding products takes no sub-category. */
        public int $productsHere,
        /** In it and in every category under it. */
        public int $products,
        public ?int $storeRank,
        public ?int $baseRank,
        /** Individuals see it in the store shown — a store that never switched it shows it to both. */
        public bool $forIndividuals,
        /** Companies see it in the store shown. */
        public bool $forCompanies,
        /** The line under its shop page's heading (shop-design.md §10.5). */
        public ?string $descriptionAr = null,
        public ?string $descriptionEn = null,
        /** The banner on top of its shop page; none when it has none of its own. */
        public ?BannerData $banner = null,
    ) {}
}
