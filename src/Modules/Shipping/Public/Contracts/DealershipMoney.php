<?php

declare(strict_types=1);

namespace Modules\Shipping\Public\Contracts;

use DateTimeImmutable;
use Modules\Shipping\Public\Dto\DealershipMoneyDto;
use Shared\Domain\ValueObject\StoreId;

/**
 * **A dealership's money, for its page** (changes-2026-12.md §3.8 #1, owner 2026-12-17): Shipping draws the dealership's
 * page but holds no order; the module that keeps the orders binds this. Its own permission is asked by it: null for a
 * reader who may not see the store's money.
 */
interface DealershipMoney
{
    /** Its orders, what it was paid and the refunds through it from `fromDay` to `toDay`, both included, the store's own days. */
    public function of(StoreId $store, string $partnerId, DateTimeImmutable $fromDay, DateTimeImmutable $toDay): ?DealershipMoneyDto;
}
