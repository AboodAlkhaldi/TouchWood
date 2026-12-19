<?php

declare(strict_types=1);

namespace Modules\Sales\Domain\Exception;

use Shared\Domain\Error\ErrorCategory;

/**
 * A dealership order placed where no dealership served the area is handed over only once staff assign one
 * (changes-2026-12.md §3.4 #4, P25).
 */
final class NoDealership extends SalesError
{
    public function __construct()
    {
        parent::__construct('No dealership is assigned to the order yet.');
    }

    public function type(): string
    {
        return 'sales.no_dealership';
    }

    public function category(): ErrorCategory
    {
        return ErrorCategory::Conflict;
    }
}
