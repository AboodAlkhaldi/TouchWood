<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Resource;

use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden as TypeScriptHidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A category's page in the shop (catalog.md §4.5): the path to it, its name, its sub-categories,
 * its products 24 at a time, the filters and the sort. `soldOut`: it lists nothing only for want of stock
 * or a price (amendment 39).
 */
#[TypeScript]
final class ShopCategoryPage extends Data
{
    /**
     * @param  list<ShopLinkData>  $path  the categories above it, from the top
     * @param  list<ShopLinkData>  $children
     * @param  list<ShopCardData>  $products
     * @param  array<string, array<string, array<string, mixed>>>  $cardFacts  product id => `{module}.{key}` => what that module adds to its card (amendment 32), read for this viewer, never kept
     * @param  string|null  $next  where Show More starts; null on the last page
     */
    public function __construct(
        public string $name,
        public string $slug,
        public array $path,
        public array $children,
        public array $products,
        public ?string $next,
        public ShopFiltersData $filters,
        public ShopAddressData $address,
        public array $cardFacts = [],
        public bool $soldOut = false,
        /** @var list<string> the category's id and those above it, from the top: what the slots above its list are asked with (amendment 41(a)) */
        #[Hidden, TypeScriptHidden]
        public array $categoryPath = [],
        /** The line under its heading (shop-design.md §5.1). */
        public ?string $description = null,
        /** How many products the chosen filters show, every page of them: «Showing 1–24 of 918». */
        public int $total = 0,
        /** The banner on top of the page, its own or inherited (changes-2026-12.md §5); none draws today's plain heading. */
        public ?ShopBannerData $banner = null,
    ) {}
}
