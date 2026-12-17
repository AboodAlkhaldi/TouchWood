<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The staff customer page's `sales.carts` section (changes-2026-12.md §4.2): a block per store the reader holds `sales.cart.view` in, and the customer for the Message link. */
#[TypeScript]
final class CartsCustomerSectionData extends Data
{
    /**
     * @param  list<StaffCustomerCartData>  $stores
     */
    public function __construct(
        public string $customerId,
        public array $stores,
    ) {}
}
