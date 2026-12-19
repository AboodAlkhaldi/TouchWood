<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\ViewCustomerCarts;

use Shared\Domain\ValueObject\Money;

/** A cart line: the product's name in the reader's language, the size's code, RETAIL or WHOLESALE, the pieces and today's price of the line (null when it has none). */
final readonly class CustomerCartLine
{
    public function __construct(
        public string $variantId,
        public string $name,
        public string $code,
        public string $mode,
        public int $quantity,
        public ?Money $total,
    ) {}
}
