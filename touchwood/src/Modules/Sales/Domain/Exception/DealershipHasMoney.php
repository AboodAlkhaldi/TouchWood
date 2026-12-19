<?php

declare(strict_types=1);

namespace Modules\Sales\Domain\Exception;

use Shared\Domain\Error\ErrorCategory;

/**
 * A dealership order's dealership is not changed once money was marked paid to it or refunded through it (changes-2026-12.md
 * §3.6): that money is the dealership's; voided first, it may change.
 */
final class DealershipHasMoney extends SalesError
{
    public function __construct()
    {
        parent::__construct('Money was marked paid to this dealership or refunded through it: void it before changing the dealership.');
    }

    public function type(): string
    {
        return 'sales.dealership_has_money';
    }

    public function category(): ErrorCategory
    {
        return ErrorCategory::Conflict;
    }
}
