<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Contracts\Foundation\Application;
use Modules\Platform\Public\Contracts\StoreChoices;
use Modules\Platform\Public\Dto\MoneyData;
use Modules\Platform\Public\Dto\StoreDto;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Public\Contracts\SalesReports;
use Modules\Sales\Public\Dto\DealershipMoneyDto;
use Modules\Shipping\Public\Contracts\ShippingApi;
use Modules\Shipping\Public\Enums\DeliveryMode;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\Money;

/**
 * The Dealerships report's data (changes-2026-12.md §3.8 #2): for a reader holding `sales.order.view` in the store - the
 * permission behind the dashboard's Sales figures (dashboard.md §5) - the store's switched-on dealerships and every other
 * with money in the days, side by side, by name in the reader's language, then "Unassigned" (the orders whose money goes
 * to a dealership with none assigned yet), then their total: the dashboard's Dealerships figures. The days default to this
 * month so far, in the store's own days.
 */
final readonly class DealershipsReportPages
{
    public const string PERMISSION = SalesPermissions::ORDER_VIEW;

    public function __construct(
        private Application $app,
        private StoreChoices $choices,
        private SalesReports $reports,
        private ShippingApi $shipping,
    ) {}

    /** @throws Unauthorized */
    public function report(?string $storeCode, ?string $from, ?string $to): DealershipsReportPage
    {
        $offered = $this->choices->forJobs(self::PERMISSION);
        $store = self::chosen($offered, $storeCode) ?? throw new Unauthorized(self::PERMISSION);
        $locale = $this->app->getLocale() === 'en' ? 'en' : 'ar';
        [$first, $last, $today] = self::range($store, $from, $to);
        $rows = [];

        foreach ($this->reports->dealershipMoney($store->storeId(), new DateTimeImmutable($first), new DateTimeImmutable($last)) as $row) {
            $rows[$row->partnerId ?? ''] = $row;
        }

        // The dealerships switched on now, with nothing in the days too.
        foreach ($this->shipping->dealerships($store->storeId(), $locale) as $dealership) {
            $zero = Money::zero($store->currencyCode);
            $rows[$dealership->partnerId] ??= new DealershipMoneyDto($dealership->partnerId, $dealership->nameAr, $dealership->nameEn, 0, $zero, $zero, $zero);
        }

        $unassigned = (string) __('sales::admin_dealerships_report.unassigned');
        $name = static fn (DealershipMoneyDto $row): string => $row->partnerId === null ? $unassigned : ($locale === 'en' ? $row->nameEn : $row->nameAr);
        $rows = array_values($rows);
        // By name, the orders with no dealership yet last.
        usort($rows, static fn (DealershipMoneyDto $a, DealershipMoneyDto $b): int => [$a->partnerId === null, mb_strtolower($name($a)), $a->partnerId] <=> [$b->partnerId === null, mb_strtolower($name($b)), $b->partnerId]);
        $zero = Money::zero($store->currencyCode);
        $total = new DealershipMoneyDto(null, '', '', 0, $zero, $zero, $zero);

        foreach ($rows as $row) {
            $total = new DealershipMoneyDto(null, '', '', $total->orders + $row->orders, $total->ordersTotal->add($row->ordersTotal), $total->paidTo->add($row->paidTo), $total->refundsThrough->add($row->refundsThrough));
        }

        $data = static fn (DealershipMoneyDto $row, ?string $id, string $label): DealershipMoneyRowData => new DealershipMoneyRowData(
            $id, $label, $row->orders,
            MoneyData::of($row->ordersTotal, $store, $locale), MoneyData::of($row->paidTo, $store, $locale), MoneyData::of($row->refundsThrough, $store, $locale),
        );

        return new DealershipsReportPage(
            $store->code,
            array_map(static fn (StoreDto $each): SalesStoreData => new SalesStoreData($each->code, $each->name->in($locale), $each->isActive), $offered),
            $first,
            $last,
            $today,
            array_map(static fn (DealershipMoneyDto $row): DealershipMoneyRowData => $data($row, $row->partnerId, $name($row)), $rows),
            $data($total, null, (string) __('sales::admin_dealerships_report.total')),
            $this->shipping->deliveryMode($store->storeId()) === DeliveryMode::Dealerships,
            $store->timezone,
        );
    }

    /**
     * The days asked, in the store's own calendar: both `Y-m-d`, the first not after the last; this month so far when
     * either is not a day. And today there.
     *
     * @return array{string, string, string}
     */
    public static function range(StoreDto $store, ?string $from, ?string $to): array
    {
        $today = CarbonImmutable::now($store->timezone)->format('Y-m-d');
        $day = static function (?string $value): ?string {
            $parsed = $value !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;

            return $parsed !== false && $parsed->format('Y-m-d') === $value ? $value : null;
        };
        [$first, $last] = [$day($from), $day($to)];

        if ($first === null || $last === null) {
            return [substr($today, 0, 8).'01', $today, $today];
        }

        return $first <= $last ? [$first, $last, $today] : [$last, $first, $today];
    }

    /** @param  list<StoreDto>  $offered */
    private static function chosen(array $offered, ?string $code): ?StoreDto
    {
        foreach ($offered as $store) {
            if ($code === null ? $store->isActive : strtolower($store->code) === strtolower(trim($code))) {
                return $store;
            }
        }

        return $code === null ? ($offered[0] ?? null) : null;
    }
}
