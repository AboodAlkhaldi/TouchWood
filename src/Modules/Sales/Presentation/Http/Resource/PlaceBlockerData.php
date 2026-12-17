<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One thing that stops the customer's order (changes-2026-12.md §4.3, Q35): `OrderBlocker`'s value, and whether staff
 * may pass it with its own tick (the email not verified, the waiting-orders limit) or it refuses the order.
 */
#[TypeScript]
final class PlaceBlockerData extends Data
{
    public function __construct(
        public string $code,
        public bool $passable,
    ) {}
}
