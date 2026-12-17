<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Dealerships;

use DateTimeImmutable;
use InvalidArgumentException;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Public\Contracts\SalesReports;
use Modules\Shipping\Public\Contracts\DealershipMoney;
use Modules\Shipping\Public\Dto\DealershipMoneyDto;
use Shared\Application\Authorizer;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;

/**
 * **A dealership's money on its page** (changes-2026-12.md §3.8 #1; Shipping's `DealershipMoney`): `SalesReports`'s
 * read for the one dealership, for a reader holding `sales.order.view` in the store - the permission behind the
 * dashboard's Sales figures (dashboard.md §5), since these are the same orders' money; null for anyone else.
 */
final readonly class SalesDealershipMoney implements DealershipMoney
{
    public const string PERMISSION = SalesPermissions::ORDER_VIEW;

    public function __construct(
        private SalesReports $reports,
        private Authorizer $authorizer,
        private PlatformApi $platform,
    ) {}

    public function of(StoreId $store, string $partnerId, DateTimeImmutable $fromDay, DateTimeImmutable $toDay): ?DealershipMoneyDto
    {
        if (! self::covers($this->authorizer, $store)) {
            return null;
        }

        $row = $this->reports->dealershipMoney($store, $fromDay, $toDay, $partnerId)[0] ?? null;

        if ($row === null) {
            $zero = Money::zero($this->platform->store($store)->currencyCode ?? throw new InvalidArgumentException('No such store.'));

            return new DealershipMoneyDto(0, $zero, $zero, $zero);
        }

        return new DealershipMoneyDto($row->orders, $row->ordersTotal, $row->paidTo, $row->refundsThrough);
    }

    /** Whether the reader holds `PERMISSION` in the store. */
    public static function covers(Authorizer $authorizer, StoreId $store): bool
    {
        $covered = $authorizer->storesWith(self::PERMISSION);

        return $covered === null || in_array($store->value, array_map(static fn (StoreId $one): string => $one->value, $covered), true);
    }
}
