<?php

declare(strict_types=1);

namespace Modules\Content\Public\Contracts;

use Modules\Content\Public\Dto\DealershipPartnerDto;
use Shared\Domain\ValueObject\StoreId;

/**
 * A store's partners of kind Dealership (changes-2026-12.md §2.2, §3.3), for Shipping's order side of each. A partner of
 * kind Partner, or of another store, is never among them. One query.
 */
interface DealershipPartners
{
    /**
     * The store's dealerships, drafts and published, by name in the language - or only those of `$ids` among them (an id
     * that is no dealership of the store is left out).
     *
     * @param  list<string>|null  $ids
     * @return list<DealershipPartnerDto>
     */
    public function ofStore(StoreId $store, string $locale, ?array $ids = null): array;
}
