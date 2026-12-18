<?php

declare(strict_types=1);

namespace Modules\Content\Public\Dto;

use Modules\Platform\Public\Dto\TranslatedTextDto;

/**
 * A partner of kind Dealership as other modules need it (changes-2026-12.md §3.3, §3.4 #2): Shipping keys its order side
 * on `id`, and the customer sees its name and phone. `name->en` is the Arabic name when no English one is written yet;
 * `phones` in E.164, 0 to 3 (one at least once it is published); `published` whether its page is on the shop.
 */
final readonly class DealershipPartnerDto
{
    /**
     * @param  list<string>  $phones
     */
    public function __construct(
        public string $id,
        public string $storeId,
        public TranslatedTextDto $name,
        public array $phones,
        public bool $published,
    ) {}
}
