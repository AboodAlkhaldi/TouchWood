<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Staff;

use Modules\Catalog\Public\Enums\SaleMode;
use Modules\Pricing\Public\Contracts\PricingApi;
use Modules\Pricing\Public\Dto\CartLineDto;
use Modules\Pricing\Public\Dto\CartPricesDto;
use Shared\Domain\Error\DomainError;
use Shared\Domain\ValueObject\StoreId;

/**
 * A cart's lines at today's prices, for staff who only look (changes-2026-12.md §4.2): Pricing's own answer, as
 * the shopper's cart reads it. One price for everyone (pricing.md), so no audience changes it. A cart Pricing
 * refuses to price reads as unpriced, never as an error on the staff page.
 */
final readonly class CartPricer
{
    public function __construct(
        private PricingApi $pricing,
    ) {}

    /**
     * @param  list<array{variant_id: string, sale_mode: string, quantity: int}>  $lines
     */
    public function price(StoreId $store, array $lines): ?CartPricesDto
    {
        if ($lines === []) {
            return null;
        }

        try {
            return $this->pricing->prices($store, array_map(static fn (array $line): CartLineDto => new CartLineDto($line['variant_id'], SaleMode::from($line['sale_mode']), $line['quantity']), $lines));
        } catch (DomainError) {
            return null;
        }
    }
}
