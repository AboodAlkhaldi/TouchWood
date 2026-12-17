<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\ViewCustomerCarts;

use Carbon\CarbonImmutable;
use Shared\Domain\ValueObject\Money;

/** One store's cart of the customer, read only: its lines at today's prices, what they come to, its last change. */
final readonly class CustomerCart
{
    /**
     * @param  list<CustomerCartLine>  $lines
     */
    public function __construct(
        public string $storeId,
        public array $lines,
        public ?Money $value,
        public CarbonImmutable $updatedAt,
        /** The customer's phone, for calling or WhatsApp; null when the reader may not see it. */
        public ?string $phone,
    ) {}
}
