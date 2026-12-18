<?php

declare(strict_types=1);

namespace Modules\Shipping\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dealership on the Dealerships page (changes-2026-12.md §3.2 #3): Content's partner - names, whether its page is
 * published - and its order side: set up or not, its emails, their language, on or off, how many areas it serves.
 */
#[TypeScript]
final class DealershipRowData extends Data
{
    /**
     * @param  list<string>  $emails
     */
    public function __construct(
        public string $id,
        public string $nameAr,
        public string $nameEn,
        public bool $published,
        public bool $setUp,
        public array $emails,
        public ?string $emailLocale,
        public bool $active,
        public int $areas,
    ) {}
}
