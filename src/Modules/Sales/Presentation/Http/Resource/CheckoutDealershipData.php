<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Checkout's delivery in a dealerships store (changes-2026-12.md §3.4; owner 2026-12-17): the dealership serving the
 * address's area, chosen for the customer, with its name and phones - none: "Delivery to be arranged" - whether its fee is
 * "agreed with the dealership" (nothing in the total), and whether the customer pays the dealership's staff (§3.6).
 */
#[TypeScript]
final class CheckoutDealershipData extends Data
{
    /**
     * @param  list<string>  $phones  E.164
     */
    public function __construct(
        public ?string $name,
        public array $phones,
        public bool $feeAgreed,
        public bool $paysDealership,
    ) {}
}
