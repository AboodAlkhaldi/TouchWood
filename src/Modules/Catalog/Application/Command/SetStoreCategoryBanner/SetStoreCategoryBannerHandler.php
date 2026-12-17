<?php

declare(strict_types=1);

namespace Modules\Catalog\Application\Command\SetStoreCategoryBanner;

use Modules\Catalog\Application\Audit\ListAudit;
use Modules\Catalog\Application\CatalogPermissions;
use Modules\Catalog\Application\Listing\StoreListingChange;
use Modules\Catalog\Application\Lists\BannerInput;
use Modules\Catalog\Domain\Exception\InvalidCatalogAttribute;
use Modules\Catalog\Domain\Repository\ListLocks;
use Modules\Catalog\Domain\Repository\StoreCategoryBannerRepository;
use Modules\Catalog\Domain\ValueObject\CategoryBanner;
use Shared\Application\Authorizer;
use Shared\Application\PermissionScope;
use Shared\Application\Unauthorized;

/**
 * **A store's default banner** (changes-2026-12.md §5, catalog.md amendment 50): the banner a category shows when it and
 * every category above it has none, under `catalog.category.manage` **in that store**. Taken under the categories' lock,
 * so the shop's kept pages are replaced with it. Audited in the store; nothing changed, nothing recorded.
 */
final readonly class SetStoreCategoryBannerHandler
{
    public const string PERMISSION = CatalogPermissions::CATEGORY_MANAGE;

    public function __construct(
        private StoreListingChange $change,
        private StoreCategoryBannerRepository $defaults,
        private BannerInput $banners,
        private Authorizer $authorizer,
    ) {}

    /**
     * @throws InvalidCatalogAttribute|Unauthorized
     */
    public function handle(SetStoreCategoryBanner $command): void
    {
        // The files come from the category upload, which takes All stores: the categories are every store's.
        $this->authorizer->authorize(self::PERMISSION, PermissionScope::allStores());
        $store = $this->change->authorize(self::PERMISSION, $command->storeId);

        $this->change->runAfterProducts(ListLocks::CATEGORIES, function () use ($command, $store): array {
            // Inside, so a retried attempt asks again: a file may have been deleted meanwhile.
            [$banner] = $this->banners->of($command->banner);
            $was = $this->defaults->in($store->value);

            if ($banner == $was) {
                return [null, []];
            }

            $this->defaults->set($store->value, $banner);

            return [null, [ListAudit::replaced('category', 'default_banner_set', $store->value, 'default_banner', self::kept($was), self::kept($banner))]];
        });
    }

    private static function kept(?CategoryBanner $banner): ?string
    {
        return $banner === null ? null : implode(' ', $banner->mediaIds());
    }
}
