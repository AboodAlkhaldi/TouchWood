<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Query\ListDealerships;

final readonly class ListDealerships
{
    public function __construct(
        public string $storeId,
        public string $locale,
    ) {}
}
