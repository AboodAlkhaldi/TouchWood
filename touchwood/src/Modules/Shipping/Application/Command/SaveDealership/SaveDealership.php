<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Command\SaveDealership;

/**
 * A dealership's order side, saved whole (changes-2026-12.md §3.3). `groups` are its areas by fee: each a fee in the store
 * currency's smallest unit, or null for "agreed with the dealership", and its place ids. `seenVersion` is the version the
 * page read, 0 for an order side not set up yet.
 */
final readonly class SaveDealership
{
    /**
     * @param  list<string>  $emails
     * @param  list<array{fee: int|null, places: list<string>}>  $groups
     */
    public function __construct(
        public string $storeId,
        public string $partnerId,
        public int $seenVersion,
        public array $emails,
        public string $emailLocale,
        public bool $active,
        public ?string $notes,
        public array $groups,
    ) {}
}
