<?php

declare(strict_types=1);

namespace Modules\Content\Application\Command\OrderPartners;

/** The store's partners dragged into the home strip's order (changes-2026-12.md §2.4, Content › Partners): every one, each once. */
final readonly class OrderPartners
{
    /**
     * @param  list<string>  $partnerIds  first to last
     */
    public function __construct(
        public ?string $storeId,
        public array $partnerIds,
    ) {}
}
