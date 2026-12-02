<?php

declare(strict_types=1);

namespace Modules\Promotions\Domain\Repository;

/**
 * One lock per store for every staff change of its coupons, segments and gift levels: taken first,
 * inside the change's own transaction (see MarketingChange).
 */
interface PromotionsLocks
{
    public function lockStore(string $storeId): void;
}
