<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Staff;

use Carbon\CarbonImmutable;
use Modules\Access\Public\Enums\AccountType;
use Shared\Domain\ValueObject\Money;

/** A customer's cart as staff's list shows it: the customer, how much is in it, what it comes to today, its last change. */
final readonly class StaffCartRow
{
    public function __construct(
        public string $cartId,
        public string $customerId,
        public string $customerName,
        public AccountType $accountType,
        /** Null when the reader may not see this customer's contact details (access.md amendment 72(e)). */
        public ?string $phone,
        /** Whether the reader may open the customer's page. */
        public bool $mayOpen,
        public int $lines,
        public int $pieces,
        /** Today's price of the lines that have one; null when none has. */
        public ?Money $value,
        public CarbonImmutable $updatedAt,
    ) {}
}
