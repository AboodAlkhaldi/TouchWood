<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Exception;

use Shared\Domain\Error\ErrorCategory;

/**
 * An area another dealership of the store already serves (changes-2026-12.md §3.3, owner Q18 (a)): each area belongs to one
 * dealership. Named in both languages, with that dealership's names; it is taken off there first.
 */
final class AreaTaken extends ShippingError
{
    public function __construct(
        public readonly string $placeId,
        public readonly string $nameAr,
        public readonly string $nameEn,
        public readonly string $dealershipAr,
        public readonly string $dealershipEn,
    ) {
        parent::__construct("{$this->nameEn} is already served by {$this->dealershipEn}.");
    }

    public function type(): string
    {
        return 'shipping.area_taken';
    }

    public function category(): ErrorCategory
    {
        return ErrorCategory::Conflict;
    }

    public function context(): array
    {
        return ['place' => $this->placeId, 'name_ar' => $this->nameAr, 'name_en' => $this->nameEn, 'dealership_ar' => $this->dealershipAr, 'dealership_en' => $this->dealershipEn];
    }
}
