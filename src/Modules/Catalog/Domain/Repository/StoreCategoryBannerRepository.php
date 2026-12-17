<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\Repository;

use Modules\Catalog\Domain\ValueObject\CategoryBanner;

/**
 * Each store's default banner (changes-2026-12.md §5, `catalog.store_category_banners`): the one a category with no banner
 * of its own, and none above it, shows in that store. One row a store, or none; every call names the store.
 * Written under the categories' lock.
 */
interface StoreCategoryBannerRepository
{
    public function in(string $storeId): ?CategoryBanner;

    /** Keeps this banner as the store's default; none removes the row. */
    public function set(string $storeId, ?CategoryBanner $banner): void;

    /**
     * @return list<string> the stores whose default banner shows this media
     */
    public function storesWith(string $mediaId): array;
}
