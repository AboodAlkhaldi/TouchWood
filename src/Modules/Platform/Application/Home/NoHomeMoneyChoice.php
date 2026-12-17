<?php

declare(strict_types=1);

namespace Modules\Platform\Application\Home;

use Modules\Platform\Public\Contracts\HomeMoneyChoice;
use Modules\Platform\Public\Dto\HomeScope;

/** No module binds a choice of whose money: the home never offers it (dashboard.md §11). */
final readonly class NoHomeMoneyChoice implements HomeMoneyChoice
{
    public function offered(HomeScope $scope): bool
    {
        return false;
    }
}
