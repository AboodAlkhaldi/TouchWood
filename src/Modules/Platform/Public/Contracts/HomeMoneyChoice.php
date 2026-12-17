<?php

declare(strict_types=1);

namespace Modules\Platform\Public\Contracts;

use Modules\Platform\Public\Dto\HomeScope;

/**
 * **Whether the admin home offers All / Site / Dealerships** (changes-2026-12.md §3.8 #3, P15, P24; dashboard.md §11):
 * only when its scope - the store chosen, or every store for All Stores - holds a store that delivers by dealerships.
 * Platform knows nothing of delivery: the module that owns the money binds its answer; with none bound, never.
 */
interface HomeMoneyChoice
{
    public function offered(HomeScope $scope): bool;
}
