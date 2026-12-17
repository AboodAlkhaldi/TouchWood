<?php

declare(strict_types=1);

namespace Modules\Sales\Domain\Exception;

use Shared\Domain\Error\ErrorCategory;

/** An order whose money comes to us (`money_to = STORE`, changes-2026-12.md §3.6): never marked paid to a dealership nor refunded through one. */
final class MoneyComesToStore extends SalesError
{
    public function __construct()
    {
        parent::__construct("This order's money comes to the store: it is never paid to or refunded through a dealership.");
    }

    public function type(): string
    {
        return 'sales.money_comes_to_store';
    }

    public function category(): ErrorCategory
    {
        return ErrorCategory::Conflict;
    }
}
