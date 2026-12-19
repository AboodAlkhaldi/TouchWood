<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Command\SetStaffContactOnly;

final readonly class SetStaffContactOnly
{
    public function __construct(
        public string $storeId,
        public bool $on,
    ) {}
}
