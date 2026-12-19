<?php

declare(strict_types=1);

namespace Modules\Sales\Domain\Model;

use DateTimeImmutable;

/**
 * An order as it is placed (sales.md §1.3 step 7, §5 `orders`): everything snapshotted — the customer,
 * the address, the totals, the rules it was placed under, the shipping and its carrier — waiting for approval, unpaid, nothing
 * shipped. Amounts in its currency's smallest unit.
 */
final readonly class NewOrder
{
    /**
     * @param  array<string, mixed>  $address
     * @param  list<NewOrderLine>  $lines
     */
    public function __construct(
        public string $id,
        public string $storeId,
        public string $number,
        public string $quoteId,
        public string $customerId,
        public string $audience,
        public string $locale,
        public string $currencyCode,
        public string $customerName,
        public string $customerEmail,
        public string $customerPhone,
        public array $address,
        public string $wayToPay,
        public ?string $couponId,
        public ?string $couponCode,
        public int $couponDiscount,
        public int $pointsUsed,
        public int $pointsDiscount,
        public int $grossSubtotal,
        public int $netSubtotal,
        public int $goodsTotal,
        public OrderShipping $shipping,
        public int $taxableBase,
        public int $vat,
        public int $vatRateBasisPoints,
        public int $orderTotal,
        public ?string $giftLevelId,
        /** Whether the store was wired to a provider when the order was placed — as Inventory's hold fixed it. */
        public bool $wired,
        public DateTimeImmutable $placedAt,
        public array $lines,
        /** Placed or paid in test mode: numbered apart, left out of every figure, never shipped (§9.5 #14). */
        public bool $isTest = false,
        /** The terms ticked at checkout (flags-2026-11.md S3.3, F16); null only on orders placed before the tick. */
        public ?AcceptedTerms $terms = null,
        /** By carriers or a dealership, and who receives the money (changes-2026-12.md §3.4, §3.6); null: carriers, the store. */
        public ?OrderDelivery $delivery = null,
        /** Placed by a staff member for the customer, with their note; the terms confirmed by them (changes-2026-12.md §4.3). */
        public ?PlacedByStaff $placedBy = null,
    ) {}
}
