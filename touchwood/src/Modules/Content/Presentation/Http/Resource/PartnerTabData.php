<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tab another module adds to a dealership's page beside "Page" (changes-2026-12.md §2.5, P8): Shipping's "Orders", a link
 * to its own page under its own permission.
 */
#[TypeScript]
final class PartnerTabData extends Data
{
    public function __construct(
        public string $key,
        public string $label,
        public string $href,
    ) {}
}
