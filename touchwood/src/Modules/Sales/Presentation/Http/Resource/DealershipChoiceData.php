<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One of the store's switched-on dealerships, for Assign Dealership on an order (changes-2026-12.md §3.7). */
#[TypeScript]
final class DealershipChoiceData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
    ) {}
}
