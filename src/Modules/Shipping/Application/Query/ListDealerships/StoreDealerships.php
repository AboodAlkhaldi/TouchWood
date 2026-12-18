<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Query\ListDealerships;

use Modules\Shipping\Public\Enums\DeliveryMode;

/** The store's delivery mode, its staff-contact switch, and its dealerships by name. */
final readonly class StoreDealerships
{
    /**
     * @param  list<DealershipRow>  $rows
     */
    public function __construct(
        public DeliveryMode $mode,
        public bool $staffContactOnly,
        public array $rows,
    ) {}
}
