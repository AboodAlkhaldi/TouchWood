<?php

declare(strict_types=1);

namespace Modules\Catalog\Application\Command\SetStoreCategoryBanner;

use Modules\Catalog\Application\Lists\BannerFields;

/**
 * A store's default banner (changes-2026-12.md §5), sent whole; none set in it removes it.
 */
final readonly class SetStoreCategoryBanner
{
    public function __construct(
        public string $storeId,
        public BannerFields $banner = new BannerFields,
    ) {}
}
