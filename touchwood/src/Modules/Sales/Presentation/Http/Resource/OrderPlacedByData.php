<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * "Placed by <staff>" with their note, on the staff order page (changes-2026-12.md §4.3, owner 2026-12-17): an order a
 * staff member placed for the customer. The name null when it is not to be shown to the reader ("Our team"); the terms
 * the order keeps were confirmed by phone by `termsConfirmedBy` (P28).
 */
#[TypeScript]
final class OrderPlacedByData extends Data
{
    public function __construct(
        public ?string $name,
        public string $note,
        public ?string $termsConfirmedBy,
    ) {}
}
