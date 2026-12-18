<?php

declare(strict_types=1);

namespace Modules\Sales\Domain\Exception;

use Shared\Domain\Error\ErrorCategory;

/** An order whose money goes to its dealership (changes-2026-12.md §3.6, P13): staff mark it paid to the dealership and record its refunds through the dealership - never a payment or a refund of ours, nor an online payment request. */
final class MoneyGoesToDealership extends SalesError
{
    public function __construct()
    {
        parent::__construct("The customer pays this order's dealership: its money is marked paid to the dealership, never recorded as received.");
    }

    public function type(): string
    {
        return 'sales.money_goes_to_dealership';
    }

    public function category(): ErrorCategory
    {
        return ErrorCategory::Conflict;
    }
}
