<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Content › Partners (changes-2026-12.md §2.5): the store's partners in the home strip's order - dragged here - and how
 * many the strip would show now (published and ticked; it is drawn from 6).
 */
#[TypeScript]
final class PartnersPageData extends Data
{
    /**
     * @param  list<ContentStoreData>  $stores
     * @param  list<PartnerRowData>  $partners
     */
    public function __construct(
        public array $stores,
        public string $storeCode,
        public string $storeId,
        public array $partners,
        public int $onStrip,
        public int $stripMinimum,
    ) {}
}
