<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\ViewCustomerCarts;

/** A customer's carts, as the staff customer page's Cart section reads them: the stores where the reader holds `sales.cart.view`. */
final readonly class ViewCustomerCarts
{
    public function __construct(
        public string $customerId,
        public string $locale,
    ) {}
}
