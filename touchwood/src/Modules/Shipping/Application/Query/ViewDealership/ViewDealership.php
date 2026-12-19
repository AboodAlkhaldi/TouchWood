<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Query\ViewDealership;

final readonly class ViewDealership
{
    public function __construct(
        public string $storeId,
        public string $partnerId,
        public string $locale,
    ) {}
}
