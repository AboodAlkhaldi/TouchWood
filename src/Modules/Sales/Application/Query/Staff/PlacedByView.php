<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Staff;

/**
 * "Placed by <staff>" with their note (changes-2026-12.md §4.3, owner 2026-12-17): an order a staff member placed for
 * the customer. The name as the reader may see it (`StaffReader::staff`: null when it is not to be shown); the terms on
 * the order confirmed by phone by the same person (P28).
 */
final readonly class PlacedByView
{
    public function __construct(
        public ?string $name,
        public string $note,
        public ?string $termsConfirmedBy,
    ) {}
}
