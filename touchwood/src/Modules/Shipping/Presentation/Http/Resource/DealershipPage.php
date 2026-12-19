<?php

declare(strict_types=1);

namespace Modules\Shipping\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dealership's Orders tab (changes-2026-12.md §2.5, §3.3, P8): beside its Page tab (Content's, `pageHref`), its order
 * side - emails, their language, on or off, notes, and its areas by fee, picked with the carriers' place picker from the
 * store's countries (`countries`). `version` is sent back with Save (0 while not set up); `mayManage` offers the form,
 * read-only without it. In a carriers store the page says the dealership is not used until the store turns
 * dealerships on (`deliveryMode`). Its Money block (`money`; changes-2026-12.md §3.8 #1) follows the days in the address.
 */
#[TypeScript]
final class DealershipPage extends Data
{
    /**
     * @param  list<string>  $phones
     * @param  list<string>  $emails
     * @param  list<DealershipFeeGroupData>  $groups
     * @param  list<CountryOptionData>  $countries
     */
    public function __construct(
        public string $id,
        public string $nameAr,
        public string $nameEn,
        public array $phones,
        public bool $published,
        public bool $setUp,
        public array $emails,
        public string $emailLocale,
        public bool $active,
        public string $notes,
        public int $version,
        public array $groups,
        public array $countries,
        public bool $mayManage,
        public string $deliveryMode,
        public string $storeCode,
        public string $storeName,
        public string $currency,
        public int $decimals,
        public string $pageHref,
        /** Its money over the days chosen (changes-2026-12.md §3.8 #1); null for a reader who may not see the store's money. */
        public ?DealershipMoneyData $money = null,
    ) {}
}
