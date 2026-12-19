<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Exception;

use Shared\Domain\Error\ErrorCategory;

/**
 * A dealership's order side changed since the page read it: two staff saving at once - the first wins, the second is told
 * to reload rather than writing over it (as a carrier's prices, §8 #3).
 */
final class DealershipChanged extends ShippingError
{
    public function __construct(public readonly string $partnerId)
    {
        parent::__construct("The order side of dealership {$this->partnerId} changed meanwhile.");
    }

    public function type(): string
    {
        return 'shipping.dealership_changed';
    }

    public function category(): ErrorCategory
    {
        return ErrorCategory::Conflict;
    }
}
