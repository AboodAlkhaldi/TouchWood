<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Exception;

use Shared\Domain\Error\ErrorCategory;

/**
 * An area that cannot be served (changes-2026-12.md §3.3): not a region or a city of a country the store ships to, or no
 * longer in use - a retired place stays only on the dealership that already has it.
 */
final class AreaNotAvailable extends ShippingError
{
    public function __construct(public readonly string $placeId)
    {
        parent::__construct("{$this->placeId} cannot be a dealership's area in this store.");
    }

    public function type(): string
    {
        return 'shipping.area_not_available';
    }

    public function category(): ErrorCategory
    {
        return ErrorCategory::Invalid;
    }

    public function context(): array
    {
        return ['place' => $this->placeId];
    }
}
