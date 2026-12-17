<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Command\SetDeliveryMode;

final readonly class SetDeliveryMode
{
    /** @param  string  $mode  `CARRIERS` or `DEALERSHIPS` */
    public function __construct(
        public string $storeId,
        public string $mode,
    ) {}
}
