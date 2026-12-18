<?php

declare(strict_types=1);

namespace Modules\Content\Public\Contracts;

use Modules\Content\Public\Dto\PartnerPageTabDto;
use Shared\Domain\ValueObject\StoreId;

/**
 * What a module implements to add a tab to a dealership's panel page (changes-2026-12.md §2.5, P8): Shipping's "Orders".
 * It answers null when the person reading may not open it. Content never knows what is behind it: the tab is a link to
 * the module's own page, under its own permission, which asks again.
 */
interface PartnerPageTab
{
    public function tabFor(string $partnerId, StoreId $store): ?PartnerPageTabDto;
}
