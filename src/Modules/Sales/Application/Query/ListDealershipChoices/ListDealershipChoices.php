<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\ListDealershipChoices;

/** The store's switched-on dealerships an order may be assigned to (changes-2026-12.md §3.7), in the reader's language. */
final readonly class ListDealershipChoices
{
    public function __construct(
        public string $storeId,
        public string $locale,
    ) {}
}
