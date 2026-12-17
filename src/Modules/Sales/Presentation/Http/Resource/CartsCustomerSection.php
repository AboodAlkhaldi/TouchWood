<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Modules\Access\Public\Contracts\CustomerPageSection;
use Modules\Sales\Application\Query\ViewCustomerCarts\ViewCustomerCartsHandler;
use Shared\Application\Unauthorized;

/**
 * The customer's carts on the staff customer page (changes-2026-12.md §4.2; access.md amendment 72(a)), drawn by
 * `resources/js/sections/customer/sales-carts.tsx`: no section at all for a reader who holds `sales.cart.view` nowhere.
 */
final readonly class CartsCustomerSection implements CustomerPageSection
{
    public function __construct(
        private StaffCartPages $pages,
        private ViewCustomerCartsHandler $handler,
    ) {}

    public function sectionFor(string $customerId): ?array
    {
        try {
            /** @var array<string, mixed> */
            return json_decode($this->pages->customerSection($customerId, $this->handler)->toJson(), true, flags: JSON_THROW_ON_ERROR);
        } catch (Unauthorized) {
            return null;
        }
    }
}
