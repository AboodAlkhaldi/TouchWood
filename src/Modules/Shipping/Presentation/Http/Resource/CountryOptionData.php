<?php

declare(strict_types=1);

namespace Modules\Shipping\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A country the store ships to, as the dealership's area picker starts from it (changes-2026-12.md §3.3). */
#[TypeScript]
final class CountryOptionData extends Data
{
    public function __construct(
        public string $code,
        public string $name,
    ) {}
}
