<?php

declare(strict_types=1);

namespace Modules\Sales\Public\Dto;

use Shared\Domain\ValueObject\Money;

/** One line of an order as Ops' message shows it (`SalesReports::orderForMessage`): as sold, never today's. */
final readonly class OrderMessageLineDto
{
    /**
     * @param  list<array{attribute: string, value: string}>  $values  the size's values, in the language asked
     */
    public function __construct(
        /** The product's name as sold, in the language asked (the Arabic one where it had no English). */
        public string $name,
        public array $values,
        public int $quantity,
        /** The line's total as sold, before the coupon and the points; 0 for the gift. */
        public Money $total,
        public bool $gift,
        /** The product's unit of sale when it was ordered (shop-design.md §10.7, P25): PIECE, SET, PAIR, METRE, CARTON or BOX. */
        public string $saleUnit = 'PIECE',
        /** The size's code as sold (a dealership's email lists it, changes-2026-12.md §3.5 #3). */
        public ?string $code = null,
        /** The price of one, as sold; 0 for the gift. */
        public ?Money $unitPrice = null,
    ) {}
}
