<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Home;

use Modules\Platform\Public\Contracts\HomeMoneyChoice;
use Modules\Platform\Public\Contracts\HomeStores;
use Modules\Platform\Public\Dto\HomeScope;
use Modules\Sales\Application\SalesPermissions;
use Modules\Shipping\Public\Contracts\ShippingApi;

/**
 * **The home offers All / Site / Dealerships** (changes-2026-12.md §3.8 #3, P15, P24; dashboard.md §11) when a store its
 * Sales sections speak for delivers by dealerships, as Shipping has the store's mode now. The sections that follow the
 * choice are Sales' (`sales.order.view`): a reader seeing none of them has nothing it would change.
 */
final readonly class DealershipsMoneyChoice implements HomeMoneyChoice
{
    public function __construct(
        private HomeStores $stores,
        private ShippingApi $shipping,
    ) {}

    public function offered(HomeScope $scope): bool
    {
        $stores = $this->stores->for($scope, SalesPermissions::ORDER_VIEW) ?? [];

        // One read for every store of the scope.
        return $stores !== [] && $this->shipping->dealershipStores(array_map(static fn ($store) => $store->storeId(), $stores)) !== [];
    }
}
