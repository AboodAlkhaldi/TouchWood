<?php

declare(strict_types=1);

namespace Modules\Sales\Domain\Exception;

use Shared\Domain\Error\ErrorCategory;

/**
 * Staff placing an order for a customer who has a blocker staff may pass - the email not verified, the waiting-orders
 * limit - without its own tick naming it (changes-2026-12.md §4.3, Q35, P28). Nothing is placed.
 */
final class BlockerNotPassed extends SalesError
{
    public function __construct(public readonly string $blocker)
    {
        parent::__construct('A blocker was not passed by its tick.');
    }

    public function type(): string
    {
        return 'sales.blocker_not_passed';
    }

    public function category(): ErrorCategory
    {
        return ErrorCategory::Invalid;
    }

    public function context(): array
    {
        return ['blocker' => $this->blocker];
    }
}
