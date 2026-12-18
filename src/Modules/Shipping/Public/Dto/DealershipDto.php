<?php

declare(strict_types=1);

namespace Modules\Shipping\Public\Dto;

use Shared\Domain\ValueObject\Money;

/**
 * A dealership with its order side (changes-2026-12.md §3.3, §3.4; shipping.md §2.1): its names and phones (Content's
 * partner, what the customer sees), where its order emails go and in which language, whether it is on, and - when it was
 * found for an area - the area it serves that matched (`areaPlaceId`, the city or the region) and its delivery fee there:
 * null when no fee is set, "agreed with the dealership" (R2-6 (a)), which is outside the order.
 */
final readonly class DealershipDto
{
    /**
     * @param  list<string>  $phones  E.164
     * @param  list<string>  $emails  1 to 3, lower-cased
     */
    public function __construct(
        public string $partnerId,
        public string $storeId,
        public string $nameAr,
        public string $nameEn,
        public array $phones,
        public array $emails,
        /** `ar` or `en`. */
        public string $emailLocale,
        public bool $active,
        /** Whether its page is published on the shop (Content's). */
        public bool $published,
        public ?string $areaPlaceId = null,
        public ?Money $fee = null,
    ) {}
}
