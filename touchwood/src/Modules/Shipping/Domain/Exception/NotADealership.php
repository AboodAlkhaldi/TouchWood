<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Exception;

use Shared\Domain\Error\ErrorCategory;

/**
 * An order side asked for a partner that is not a dealership of this store - a Partner, another store's, or none
 * (changes-2026-12.md §3.3).
 */
final class NotADealership extends ShippingError
{
    public function __construct(public readonly string $partnerId)
    {
        parent::__construct("{$this->partnerId} is no dealership of this store.");
    }

    public function type(): string
    {
        return 'shipping.not_a_dealership';
    }

    public function category(): ErrorCategory
    {
        return ErrorCategory::NotFound;
    }
}
