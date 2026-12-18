<?php

declare(strict_types=1);

namespace Modules\Sales\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use InvalidArgumentException;
use Modules\Payments\Public\Contracts\PaymentsApi;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Sales\Application\Query\OrderDeliveryView;
use Modules\Sales\Application\Query\OrderPdf\OrderPdfHandler;
use Modules\Sales\Application\Query\OrderShippingView;
use Modules\Sales\Domain\Service\OrderStatuses;
use Modules\Sales\Domain\Service\ReturnRefunds;
use Modules\Sales\Public\Contracts\SalesReports;
use Modules\Sales\Public\Dto\DealershipMoneyDto;
use Modules\Sales\Public\Dto\MoneyByWayDto;
use Modules\Sales\Public\Dto\MoneyDayDto;
use Modules\Sales\Public\Dto\MoneyDaysDto;
use Modules\Sales\Public\Dto\MoneyRecordMessageDto;
use Modules\Sales\Public\Dto\OrderMessageDto;
use Modules\Sales\Public\Dto\OrderMessageLineDto;
use Modules\Sales\Public\Dto\ProductNetSaleDto;
use Modules\Sales\Public\Dto\ProductNetSalesPageDto;
use Modules\Sales\Public\Dto\ProductSaleDto;
use Modules\Sales\Public\Dto\ProductSalesPageDto;
use Modules\Sales\Public\Dto\ProductSalesTotalsDto;
use Modules\Sales\Public\Dto\ReturnMessageDto;
use Modules\Sales\Public\Dto\RevenueDayDto;
use Modules\Sales\Public\Dto\SalesCountsDto;
use Modules\Sales\Public\Dto\TransfersWaitingDto;
use Modules\Sales\Public\Dto\WaitingRefundDto;
use Modules\Sales\Public\Enums\MoneyScope;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;
use stdClass;

/** `SalesReports` in SQL (sales.md §2.5): Ops' reads of orders, returns and money. */
final readonly class DatabaseSalesReports implements SalesReports
{
    public function __construct(
        private ConnectionInterface $db,
        private PlatformApi $platform,
        private PaymentsApi $payments,
    ) {}

    public function orderForMessage(string $orderId, string $locale): ?OrderMessageDto
    {
        $order = Ulids::valid($orderId) ? $this->db->table('sales.orders')->where('id', strtolower($orderId))->first() : null;

        if (! $order instanceof stdClass) {
            return null;
        }

        $arabic = $locale === 'ar';
        $money = static fn (mixed $minor): Money => Money::of((int) $minor, (string) $order->currency_code);
        $delivery = OrderDeliveryView::of((array) $order);
        /** @var array<string, mixed> $address */
        $address = json_decode((string) $order->address, true, 512, JSON_THROW_ON_ERROR);
        $lines = $this->db->table('sales.order_lines')->where('order_id', $order->id)->orderBy('is_gift')->orderBy('id')
            ->get(['name_ar', 'name_en', 'variant_values', 'code', 'quantity', 'unit_minor', 'total_minor', 'is_gift', 'sale_unit'])->all();
        $held = (int) $order->paid_minor - (int) $order->refunded_minor;

        return new OrderMessageDto(
            (string) $order->id, (string) $order->number, (string) $order->store_id, (string) $order->customer_id, (string) $order->locale,
            (string) $order->status, (string) $order->shipment_status, (string) $order->way_to_pay,
            array_values(array_map(static function (stdClass $line) use ($arabic, $money): OrderMessageLineDto {
                /** @var list<array{attributeAr: string, attributeEn: string, valueAr: string, valueEn: string}> $values */
                $values = json_decode((string) $line->variant_values, true, 512, JSON_THROW_ON_ERROR);

                return new OrderMessageLineDto(
                    $arabic ? (string) $line->name_ar : (string) $line->name_en,
                    array_map(static fn (array $value): array => [
                        'attribute' => $arabic ? $value['attributeAr'] : $value['attributeEn'],
                        'value' => $arabic ? $value['valueAr'] : $value['valueEn'],
                    ], $values),
                    (int) $line->quantity, $money($line->total_minor), (bool) $line->is_gift, (string) $line->sale_unit,
                    (string) $line->code, $money($line->unit_minor),
                );
            }, $lines)),
            $money($order->net_subtotal_minor), $money($order->coupon_discount_minor), $money($order->points_discount_minor),
            $money($order->shipping_fee_minor), $money($order->vat_minor), $money($order->order_total_minor),
            OrderShippingView::of((array) $order)->carrier($arabic ? 'ar' : 'en'),
            $order->tracking_number === null ? null : (string) $order->tracking_number,
            $order->status === 'REJECTED' && $order->decision_reason !== null ? (string) $order->decision_reason : null,
            $order->cancel_reason === null ? null : (string) $order->cancel_reason,
            (string) ($address['recipientName'] ?? ''), (string) ($address['formatted'] ?? ''),
            $order->tracking_link === null ? null : (string) $order->tracking_link,
            (bool) $order->shipping_fee_pending,
            (bool) $order->is_test,
            $delivery->byDealership,
            $delivery->name($arabic ? 'ar' : 'en'),
            $delivery->phones,
            $delivery->feeAgreed,
            $delivery->partnerId,
            $delivery->moneyTo,
            OrderStatuses::payment((int) $order->due_minor, (int) $order->paid_minor, (int) $order->refunded_minor)->value,
            $money(max(0, (int) $order->due_minor - $held)),
            CarbonImmutable::parse((string) $order->placed_at),
            (string) $order->customer_name, (string) $order->customer_phone,
            $order->customer_email === null ? null : (string) $order->customer_email,
            OrderPdfHandler::mapLink($address),
            $order->placed_by !== null,
        );
    }

    public function moneyRecordForMessage(string $moneyRecordId): ?MoneyRecordMessageDto
    {
        if (! Ulids::valid($moneyRecordId)) {
            return null;
        }

        // A payment or a refund: the two tables' ids are ULIDs, so one id is in one of them at most.
        $record = static fn (Builder $kind): Builder => $kind->where('id', strtolower($moneyRecordId))
            ->selectRaw('id, order_id, store_id, currency_code, amount_minor, way, happened_on::text AS happened_on, voided_at');
        $payments = $record($this->db->table('sales.payments')->selectRaw("'PAYMENT' AS kind"));
        $row = $this->db->table($payments->unionAll($record($this->db->table('sales.refunds')->selectRaw("'REFUND' AS kind"))), 'm')
            ->join('sales.orders AS o', 'o.id', '=', 'm.order_id')
            ->first(['m.*', 'o.number', 'o.customer_id', 'o.is_test']);

        return $row instanceof stdClass ? new MoneyRecordMessageDto(
            (string) $row->id, (string) $row->kind, (string) $row->order_id, (string) $row->number, (string) $row->store_id, (string) $row->customer_id,
            Money::of((int) $row->amount_minor, (string) $row->currency_code), (string) $row->way, (string) $row->happened_on, $row->voided_at !== null, (bool) $row->is_test,
        ) : null;
    }

    public function returnForMessage(string $returnId): ?ReturnMessageDto
    {
        $row = Ulids::valid($returnId) ? $this->db->table('sales.returns as r')->join('sales.orders as o', 'o.id', '=', 'r.order_id')
            ->where('r.id', strtolower($returnId))
            ->first(['r.id', 'r.order_id', 'o.number', 'r.store_id', 'o.customer_id', 'r.status', 'r.staff_reason', 'r.refund_due_minor', 'o.currency_code']) : null;

        return $row instanceof stdClass ? new ReturnMessageDto(
            (string) $row->id, (string) $row->order_id, (string) $row->number, (string) $row->store_id, (string) $row->customer_id, (string) $row->status,
            $row->status === 'REFUSED' && $row->staff_reason !== null ? (string) $row->staff_reason : null,
            $row->refund_due_minor === null ? null : Money::of((int) $row->refund_due_minor, (string) $row->currency_code),
        ) : null;
    }

    public function counts(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, MoneyScope $scope = MoneyScope::All): SalesCountsDto
    {
        if ($from >= $to) {
            return new SalesCountsDto(0, 0, 0, 0, 0, 0, 0);
        }

        [$f, $t] = [Moment::of($from), Moment::of($to)];
        $row = self::scoped($this->db->table('sales.orders'), $scope)
            ->selectRaw(
                'count(*) FILTER (WHERE (placed_at >= ? AND placed_at < ?)) AS placed,'
                ." count(*) FILTER (WHERE (placed_at >= ? AND placed_at < ?) AND status NOT IN ('CANCELLED', 'REJECTED', 'UNDELIVERED')) AS counted,"
                ." count(*) FILTER (WHERE (placed_at >= ? AND placed_at < ?) AND audience = 'PUBLIC') AS individuals,"
                ." count(*) FILTER (WHERE (placed_at >= ? AND placed_at < ?) AND audience = 'COMPANY') AS companies,"
                ." count(*) FILTER (WHERE status = 'CANCELLED' AND (cancelled_at >= ? AND cancelled_at < ?)) AS cancelled,"
                ." count(*) FILTER (WHERE status = 'REJECTED' AND (decided_at >= ? AND decided_at < ?)) AS rejected,"
                .' count(*) FILTER (WHERE (came_back_at >= ? AND came_back_at < ?)) AS came_back',
                [$f, $t, $f, $t, $f, $t, $f, $t, $f, $t, $f, $t, $f, $t],
            )
            ->where('store_id', $store->value)->where('is_test', false)
            ->where(static function (Builder $any) use ($f, $t): void {
                foreach (['placed_at', 'cancelled_at', 'decided_at', 'came_back_at'] as $column) {
                    $any->orWhere(static fn (Builder $in) => $in->where($column, '>=', $f)->where($column, '<', $t));
                }
            })
            ->first();

        return $row instanceof stdClass
            ? new SalesCountsDto((int) $row->placed, (int) $row->counted, (int) $row->individuals, (int) $row->companies, (int) $row->cancelled, (int) $row->rejected, (int) $row->came_back)
            : new SalesCountsDto(0, 0, 0, 0, 0, 0, 0);
    }

    public function moneyOn(StoreId $store, DateTimeImmutable $fromDay, DateTimeImmutable $toDay, MoneyScope $scope = MoneyScope::All): MoneyDaysDto
    {
        $read = fn (string $table): array => array_values(array_map(
            static fn (stdClass $row): MoneyByWayDto => new MoneyByWayDto((string) $row->way, (int) $row->records, Money::of((int) $row->amount, (string) $row->currency_code)),
            $this->db->table($table)
                ->where('store_id', $store->value)->whereNull('voided_at')
                ->whereNotIn('order_id', $this->db->table('sales.orders')->select('id')->where('store_id', $store->value)->where('is_test', true))
                ->when($scope !== MoneyScope::All, fn (Builder $scoped) => $scoped->whereIn('order_id', self::scoped($this->db->table('sales.orders')->select('id')->where('store_id', $store->value), $scope)))
                ->where('happened_on', '>=', $fromDay->format('Y-m-d'))->where('happened_on', '<=', $toDay->format('Y-m-d'))
                ->groupBy('way', 'currency_code')->orderBy('way')
                ->get(['way', 'currency_code', $this->db->raw('count(*) AS records'), $this->db->raw('sum(amount_minor) AS amount')])->all(),
        ));

        return new MoneyDaysDto($read('sales.payments'), $read('sales.refunds'));
    }

    public function moneyByDay(StoreId $store, DateTimeImmutable $fromDay, DateTimeImmutable $toDay, MoneyScope $scope = MoneyScope::All): array
    {
        [$from, $to] = [$fromDay->format('Y-m-d'), $toDay->format('Y-m-d')];
        /** @var array<string, array{payments: list<MoneyByWayDto>, refunds: list<MoneyByWayDto>}> $days */
        $days = [];

        // Both tables at once, grouped in SQL by day, way and currency: one query for any range.
        $moved = fn (Builder $kind, string $table): Builder => $kind
            ->selectRaw('happened_on::text AS day, way, currency_code, count(*) AS records, sum(amount_minor) AS amount')
            ->where('store_id', $store->value)->whereNull('voided_at')->whereBetween('happened_on', [$from, $to])
            ->whereNotIn('order_id', $this->db->table('sales.orders')->select('id')->whereColumn('sales.orders.store_id', "{$table}.store_id")->where('is_test', true))
            ->when($scope !== MoneyScope::All, fn (Builder $scoped) => $scoped->whereIn('order_id', self::scoped($this->db->table('sales.orders')->select('id')->where('store_id', $store->value), $scope)))
            ->groupByRaw('2, 3, 4');
        $payments = $moved($this->db->table('sales.payments')->selectRaw("'payments' AS kind"), 'sales.payments');
        $refunds = $moved($this->db->table('sales.refunds')->selectRaw("'refunds' AS kind"), 'sales.refunds');

        foreach ($payments->unionAll($refunds)->orderBy('day')->orderBy('kind')->orderBy('way')->get() as $row) {
            $day = (string) $row->day;
            $days[$day] ??= ['payments' => [], 'refunds' => []];
            $days[$day][$row->kind === 'payments' ? 'payments' : 'refunds'][] = new MoneyByWayDto(
                (string) $row->way, (int) $row->records, Money::of((int) $row->amount, (string) $row->currency_code),
            );
        }

        return array_map(
            static fn (string $day, array $moved): MoneyDayDto => new MoneyDayDto($day, $moved['payments'], $moved['refunds']),
            array_keys($days), $days,
        );
    }

    public function transfersWaiting(StoreId $store): TransfersWaitingDto
    {
        return $this->transfers($store, $this->platform->store($store)->currencyCode ?? throw new InvalidArgumentException('No such store.'), null);
    }

    public function transfersOverdue(StoreId $store): TransfersWaitingDto
    {
        $currency = $this->platform->store($store)->currencyCode ?? throw new InvalidArgumentException('No such store.');

        return $this->transfers($store, $currency, CarbonImmutable::now()->subHours($this->payments->transferCheckHours($store)));
    }

    /** `$uploadedBy`: only those whose first receipt came by then, counted as `OrderStatuses::transferOverdue` does (§9.9 #4). */
    private function transfers(StoreId $store, string $currency, ?DateTimeImmutable $uploadedBy): TransfersWaitingDto
    {
        $orders = $this->db->table('sales.orders')
            ->where('store_id', $store->value)->where('is_test', false)->where('way_to_pay', 'BANK_TRANSFER')
            ->whereIn('status', ['PENDING_APPROVAL', 'APPROVED', 'COMPLETED'])
            ->whereRaw('due_minor > paid_minor - refunded_minor');

        if ($uploadedBy !== null) {
            $orders->where(static fn (Builder $first) => $first->from('sales.transfer_documents AS d')->selectRaw('min(d.uploaded_at)')->whereColumn('d.order_id', 'sales.orders.id'), '<=', Moment::of($uploadedBy));
        }

        $row = $orders->first([$this->db->raw('count(*) AS orders'), $this->db->raw('coalesce(sum(due_minor - (paid_minor - refunded_minor)), 0) AS owed')]);

        return $row instanceof stdClass
            ? new TransfersWaitingDto((int) $row->orders, Money::of((int) $row->owed, $currency))
            : new TransfersWaitingDto(0, Money::zero($currency));
    }

    /** The statuses of an order that never counts as a sale (ops.md §1.10; sales.md §1.4). */
    private const array NOT_SALES = ['CANCELLED', 'REJECTED', 'UNDELIVERED'];

    /** The states of a return that refunds, or will: asked, accepted, received, completed. */
    private const array REFUNDING = ['REQUESTED', 'ACCEPTED', 'RECEIVED', 'COMPLETED'];

    /** The most rows a page of `productSales` or `productNetSales` holds. */
    public const int SALES_MAX = 1000;

    public function revenueByDay(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, MoneyScope $scope = MoneyScope::All): array
    {
        $place = $this->platform->store($store) ?? throw new InvalidArgumentException('No such store.');
        [$zone, $currency] = [$place->timezone, $place->currencyCode];

        if ($from >= $to) {
            return [];
        }

        [$f, $t] = [Moment::of($from), Moment::of($to)];
        /** @var array<string, array{int, int, int, int}> $sold orders, revenue, VAT and shipping, by day */
        $sold = [];
        /** @var array<string, int> $refunds */
        $refunds = [];
        /** @var array<string, int> $refundsVat */
        $refundsVat = [];
        /** @var array<string, list<WaitingRefundDto>> $waiting */
        $waiting = [];

        // The orders placed in the range that count, by the store's own day.
        foreach (self::scoped($this->db->table('sales.orders'), $scope)
            ->where('store_id', $store->value)->where('is_test', false)->where('placed_at', '>=', $f)->where('placed_at', '<', $t)
            ->whereNotIn('status', self::NOT_SALES)
            ->groupByRaw('1')
            ->selectRaw("to_char(placed_at AT TIME ZONE ?, 'YYYY-MM-DD') AS day, count(*) AS orders, sum(goods_total_minor) AS revenue, sum(vat_minor) AS vat, sum(shipping_fee_minor) AS shipping", [$zone])
            ->get() as $row) {
            $sold[(string) $row->day] = [(int) $row->orders, (int) $row->revenue, (int) $row->vat, (int) $row->shipping];
        }

        // The returns asked in the range that refund, or will: each by the day it was asked.
        $returns = self::scoped($this->db->table('sales.returns as r')->join('sales.orders as o', 'o.id', '=', 'r.order_id'), $scope, 'o.')
            ->where('r.store_id', $store->value)->where('o.is_test', false)->where('r.requested_at', '>=', $f)->where('r.requested_at', '<', $t)
            ->whereIn('r.status', self::REFUNDING)
            ->orderBy('r.requested_at')->orderBy('r.id')
            ->selectRaw("r.id, r.order_id, r.status, o.number, to_char(r.requested_at AT TIME ZONE ?, 'YYYY-MM-DD') AS day", [$zone])
            ->get()->all();
        $goods = $this->goodsOf(array_values($returns));

        foreach ($returns as $return) {
            [$id, $key] = [(string) $return->id, (string) $return->day];

            if ($return->status === 'COMPLETED') {
                $refunds[$key] = ($refunds[$key] ?? 0) + $goods[$id]['goods'];
                $refundsVat[$key] = ($refundsVat[$key] ?? 0) + $goods[$id]['vat'];
            } else {
                $waiting[$key][] = new WaitingRefundDto($id, (string) $return->number, Money::of($goods[$id]['goods'], $currency), Money::of($goods[$id]['vat'], $currency));
            }
        }

        $days = array_unique([...array_keys($sold), ...array_keys($refunds), ...array_keys($waiting)]);
        sort($days);
        $money = static fn (int $minor): Money => Money::of($minor, $currency);

        return array_map(static function (string $day) use ($sold, $refunds, $refundsVat, $waiting, $money): RevenueDayDto {
            [$orders, $revenue, $vat, $shipping] = $sold[$day] ?? [0, 0, 0, 0];
            $list = $waiting[$day] ?? [];

            return new RevenueDayDto(
                $day, $orders, $money($revenue), $money($vat), $money($shipping), $money($refunds[$day] ?? 0),
                $money(array_sum(array_map(static fn (WaitingRefundDto $one): int => $one->estimate->minorUnits, $list))), $list,
                $money($refundsVat[$day] ?? 0),
                $money(array_sum(array_map(static fn (WaitingRefundDto $one): int => $one->estimateVat->minorUnits, $list))),
            );
        }, $days);
    }

    public function productSales(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, ?string $after = null, int $limit = 100, MoneyScope $scope = MoneyScope::All): ProductSalesPageDto
    {
        $currency = $this->platform->store($store)->currencyCode ?? throw new InvalidArgumentException('No such store.');
        $limit = min(max($limit, 1), self::SALES_MAX);

        if ($from >= $to) {
            return new ProductSalesPageDto([], null);
        }

        $sold = $this->soldLines($store, Moment::of($from), Moment::of($to), $scope)->where('o.is_test', false)
            ->groupBy('l.variant_id')
            ->select('l.variant_id')
            ->selectRaw('min(l.product_id) AS product_id, sum(l.quantity) AS units, sum(l.total_minor - l.coupon_share_minor - l.points_share_minor) AS revenue');
        $query = $this->db->table($sold, 'sold');
        $cursor = $after === null ? [] : explode(':', strtolower($after));

        // A cursor is the last row's units and size; one that is not one starts at the top.
        if (count($cursor) === 2 && ctype_digit($cursor[0]) && Ulids::valid($cursor[1])) {
            $query->whereRaw('(-units, variant_id COLLATE "C") > (?, ? COLLATE "C")', [-(int) $cursor[0], $cursor[1]]);
        }

        $rows = $query->orderByRaw('-units, variant_id COLLATE "C"')->limit($limit + 1)->get(['variant_id', 'product_id', 'units', 'revenue'])->all();

        $more = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[count($rows) - 1];

        return new ProductSalesPageDto(
            array_map(static fn (stdClass $row): ProductSaleDto => new ProductSaleDto(
                (string) $row->variant_id, (string) $row->product_id, (int) $row->units, Money::of((int) $row->revenue, $currency),
            ), $rows),
            $more && $last !== null ? ((int) $last->units).':'.$last->variant_id : null,
        );
    }

    public function productSalesTotals(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, MoneyScope $scope = MoneyScope::All): ProductSalesTotalsDto
    {
        $currency = $this->platform->store($store)->currencyCode ?? throw new InvalidArgumentException('No such store.');

        if ($from >= $to) {
            return new ProductSalesTotalsDto(0, Money::zero($currency));
        }

        // The lines `productSales` groups by size, summed.
        $row = $this->soldLines($store, Moment::of($from), Moment::of($to), $scope)
            ->selectRaw('COALESCE(sum(l.quantity), 0) AS units, COALESCE(sum(l.total_minor - l.coupon_share_minor - l.points_share_minor), 0) AS revenue')
            ->first();

        return $row instanceof stdClass
            ? new ProductSalesTotalsDto((int) $row->units, Money::of((int) $row->revenue, $currency))
            : new ProductSalesTotalsDto(0, Money::zero($currency));
    }

    public function productNetSales(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, ?string $after = null, int $limit = 100, MoneyScope $scope = MoneyScope::All): ProductNetSalesPageDto
    {
        $currency = $this->platform->store($store)->currencyCode ?? throw new InvalidArgumentException('No such store.');
        $limit = min(max($limit, 1), self::SALES_MAX);

        if ($from >= $to) {
            return new ProductNetSalesPageDto([], null);
        }

        [$f, $t] = [Moment::of($from), Moment::of($to)];
        $sold = $this->soldLines($store, $f, $t, $scope)->where('o.is_test', false)
            ->groupBy('l.product_id')
            ->select('l.product_id')
            ->selectRaw('sum(l.quantity) AS units, sum(l.total_minor - l.coupon_share_minor - l.points_share_minor) AS revenue');
        $returned = self::scoped($this->db->table('sales.returns AS r')
            ->join('sales.return_lines AS rl', 'rl.return_id', '=', 'r.id')
            ->join('sales.order_lines AS l', 'l.id', '=', 'rl.order_line_id')
            ->join('sales.orders AS o', 'o.id', '=', 'r.order_id'), $scope, 'o.')
            ->where('r.store_id', $store->value)->where('o.is_test', false)->where('r.requested_at', '>=', $f)->where('r.requested_at', '<', $t)
            ->whereIn('r.status', self::REFUNDING)->where('l.is_gift', false)
            ->distinct()->select('l.product_id');
        // Every product sold in the range, or with a piece in a return asked in it — sold earlier, given back now: each
        // side holds a product once, so the full join lists each product once, `sold` read a single time.
        $products = $this->db->table($sold, 's')->joinSub($returned, 'r', 'r.product_id', '=', 's.product_id', 'full')
            ->selectRaw('coalesce(s.product_id, r.product_id) AS product_id, COALESCE(s.units, 0) AS units, COALESCE(s.revenue, 0) AS revenue');
        $query = $this->db->table($products, 'p');

        // A cursor is the last row's product; one that is not one starts at the top.
        if ($after !== null && Ulids::valid(strtolower($after))) {
            $query->whereRaw('p.product_id COLLATE "C" > ? COLLATE "C"', [strtolower($after)]);
        }

        $rows = $query->orderByRaw('p.product_id COLLATE "C"')->limit($limit + 1)->get(['p.product_id', 'p.units', 'p.revenue'])->all();

        $more = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $page = array_map(static fn (stdClass $row): string => (string) $row->product_id, $rows);
        [$refunds, $waiting] = [[], []];

        // The page's products' refunds: the returns asked in the range holding a piece of one, each counted as
        // `revenueByDay` counts it, its goods kept by line.
        if ($page !== []) {
            $returns = self::scoped($this->db->table('sales.returns as r')->join('sales.orders as o', 'o.id', '=', 'r.order_id'), $scope, 'o.')
                ->where('r.store_id', $store->value)->where('o.is_test', false)->where('r.requested_at', '>=', $f)->where('r.requested_at', '<', $t)
                ->whereIn('r.status', self::REFUNDING)
                ->whereExists(fn ($lines) => $lines->selectRaw('1')->from('sales.return_lines as rl')
                    ->join('sales.order_lines as l', 'l.id', '=', 'rl.order_line_id')
                    ->whereColumn('rl.return_id', 'r.id')->whereIn('l.product_id', $page))
                ->orderBy('r.requested_at')->orderBy('r.id')
                ->get(['r.id', 'r.order_id', 'r.status'])->all();

            $done = [];

            foreach ($returns as $return) {
                $done[(string) $return->id] = $return->status === 'COMPLETED';
            }

            foreach ($this->goodsOf(array_values($returns)) as $id => $refund) {
                foreach ($refund['lines'] as $line) {
                    if ($done[$id] ?? false) {
                        $refunds[$line['product']] = ($refunds[$line['product']] ?? 0) + $line['goods'];
                    } else {
                        $waiting[$line['product']] = ($waiting[$line['product']] ?? 0) + $line['goods'];
                    }
                }
            }
        }

        $money = static fn (int $minor): Money => Money::of($minor, $currency);

        return new ProductNetSalesPageDto(
            array_map(static fn (stdClass $row): ProductNetSaleDto => new ProductNetSaleDto(
                (string) $row->product_id, (int) $row->units, $money((int) $row->revenue),
                $money($refunds[(string) $row->product_id] ?? 0), $money($waiting[(string) $row->product_id] ?? 0),
            ), $rows),
            $more && $page !== [] ? $page[count($page) - 1] : null,
        );
    }

    public function dealershipMoney(StoreId $store, DateTimeImmutable $fromDay, DateTimeImmutable $toDay, ?string $partnerId = null): array
    {
        $place = $this->platform->store($store) ?? throw new InvalidArgumentException('No such store.');
        [$from, $to] = [$fromDay->format('Y-m-d'), $toDay->format('Y-m-d')];

        if ($from > $to || ($partnerId !== null && ! Ulids::valid($partnerId))) {
            return [];
        }

        // The store's own days: its midnight of the first, up to its midnight after the last.
        $zone = new DateTimeZone($place->timezone);
        [$f, $t] = [Moment::of(new DateTimeImmutable($from.' 00:00:00', $zone)), Moment::of((new DateTimeImmutable($to.' 00:00:00', $zone))->modify('+1 day'))];
        $partner = $partnerId === null ? null : strtolower($partnerId);
        /** @var array<string, array{string, string, int, int}> $rows names, orders and their totals */
        $rows = [];

        // Its orders whose money goes to it placed in the days that count, and its names as the newest of its orders keeps
        // them; those with no dealership yet under '' (Unassigned), so the totals are the Dealerships scope's figures.
        foreach ($this->db->table('sales.orders')
            ->where('store_id', $store->value)->where('is_test', false)->where('money_to', 'DEALERSHIP')
            ->when($partner !== null, static fn (Builder $one) => $one->where('dealership_partner_id', $partner))
            ->where(static fn (Builder $any) => $any->where(static fn (Builder $placed) => $placed->where('placed_at', '>=', $f)->where('placed_at', '<', $t))
                ->orWhereExists(fn (Builder $paid) => $paid->selectRaw('1')->from('sales.payments AS p')->whereColumn('p.order_id', 'sales.orders.id')->where('p.way', 'DEALERSHIP')->whereNull('p.voided_at')->whereBetween('p.happened_on', [$from, $to]))
                ->orWhereExists(fn (Builder $refunded) => $refunded->selectRaw('1')->from('sales.refunds AS r')->whereColumn('r.order_id', 'sales.orders.id')->where('r.way', 'DEALERSHIP')->whereNull('r.voided_at')->whereBetween('r.happened_on', [$from, $to])))
            ->groupByRaw("coalesce(dealership_partner_id, '')")
            ->selectRaw("coalesce(dealership_partner_id, '') AS partner,"
                .' (array_agg(dealership_name_ar ORDER BY placed_at DESC))[1] AS name_ar, (array_agg(dealership_name_en ORDER BY placed_at DESC))[1] AS name_en,'
                ." count(*) FILTER (WHERE placed_at >= ? AND placed_at < ? AND status NOT IN ('CANCELLED', 'REJECTED', 'UNDELIVERED')) AS orders,"
                ." coalesce(sum(order_total_minor) FILTER (WHERE placed_at >= ? AND placed_at < ? AND status NOT IN ('CANCELLED', 'REJECTED', 'UNDELIVERED')), 0) AS total", [$f, $t, $f, $t])
            ->get() as $row) {
            $rows[(string) $row->partner] = [(string) $row->name_ar, (string) $row->name_en, (int) $row->orders, (int) $row->total];
        }

        if ($rows === []) {
            return [];
        }

        // What each was paid, and refunded through it, on the days: both tables at once.
        $moved = fn (string $table): Builder => $this->db->table("{$table} AS m")->join('sales.orders AS o', 'o.id', '=', 'm.order_id')
            ->where('m.store_id', $store->value)->where('m.way', 'DEALERSHIP')->whereNull('m.voided_at')->whereBetween('m.happened_on', [$from, $to])
            ->where('o.is_test', false)->where('o.money_to', 'DEALERSHIP')
            ->when($partner !== null, static fn (Builder $one) => $one->where('o.dealership_partner_id', $partner))
            ->groupByRaw("coalesce(o.dealership_partner_id, '')")
            ->selectRaw("coalesce(o.dealership_partner_id, '') AS partner, sum(m.amount_minor) AS amount");
        /** @var array<string, array{int, int}> $money paid to it, refunded through it */
        $money = [];

        foreach ($moved('sales.payments')->selectRaw('true AS paid')->unionAll($moved('sales.refunds')->selectRaw('false AS paid'))->get() as $row) {
            $rows[(string) $row->partner] ??= ['', '', 0, 0];
            $money[(string) $row->partner] ??= [0, 0];
            $money[(string) $row->partner][(bool) $row->paid ? 0 : 1] += (int) $row->amount;
        }

        $list = [];

        foreach ($rows as $id => [$nameAr, $nameEn, $orders, $total]) {
            [$paid, $refunded] = $money[(string) $id] ?? [0, 0];
            $list[] = new DealershipMoneyDto((string) $id === '' ? null : (string) $id, $nameAr, $nameEn, $orders, Money::of($total, $place->currencyCode), Money::of($paid, $place->currencyCode), Money::of($refunded, $place->currencyCode));
        }

        // By name, the unassigned last.
        usort($list, static fn (DealershipMoneyDto $a, DealershipMoneyDto $b): int => [$a->partnerId === null, mb_strtolower($a->nameEn), $a->partnerId] <=> [$b->partnerId === null, mb_strtolower($b->nameEn), $b->partnerId]);

        return $list;
    }

    /**
     * The orders of a scope (changes-2026-12.md §3.8): all, or those whose money comes to us or goes to a dealership -
     * `$orders` the orders' alias with its dot, for a query that joins them.
     */
    private static function scoped(Builder $query, MoneyScope $scope, string $orders = ''): Builder
    {
        $moneyTo = $scope->moneyTo();

        return $moneyTo === null ? $query : $query->where("{$orders}money_to", $moneyTo);
    }

    /** The lines of the orders placed in the range that count as sales, gifts left out; test orders are left to each caller. */
    private function soldLines(StoreId $store, string $from, string $to, MoneyScope $scope = MoneyScope::All): Builder
    {
        return self::scoped($this->db->table('sales.order_lines AS l')->join('sales.orders AS o', 'o.id', '=', 'l.order_id'), $scope, 'o.')
            ->where('o.store_id', $store->value)->where('o.placed_at', '>=', $from)->where('o.placed_at', '<', $to)
            ->whereNotIn('o.status', self::NOT_SALES)->where('l.is_gift', false);
    }

    /**
     * The goods each return refunds, or would, and their VAT (§1.8, `ReturnRefunds`): a completed one counted against the
     * returns of its order completed before it, as its completion did; one not finished against every return
     * completed so far and those not finished asked before it, over the pieces received, or else asked. By
     * return id: the goods, the goods' VAT, and the goods by line with the line's product.
     *
     * @param  list<stdClass>  $returns
     * @return array<string, array{goods: int, vat: int, lines: array<string, array{product: string, goods: int}>}>
     */
    private function goodsOf(array $returns): array
    {
        $orders = array_values(array_unique(array_map(static fn (stdClass $row): string => (string) $row->order_id, $returns)));

        if ($orders === []) {
            return [];
        }

        $lines = [];
        $productOf = [];

        foreach ($this->db->table('sales.order_lines')->whereIn('order_id', $orders)->orderBy('id')
            ->get(['id', 'order_id', 'product_id', 'quantity', 'total_minor', 'coupon_share_minor', 'points_share_minor', 'vat_share_minor', 'is_gift']) as $row) {
            $productOf[(string) $row->id] = (string) $row->product_id;
            $lines[(string) $row->order_id][(string) $row->id] = [
                'quantity' => (int) $row->quantity, 'total' => (int) $row->total_minor, 'coupon' => (int) $row->coupon_share_minor,
                'points' => (int) $row->points_share_minor, 'vat' => (int) $row->vat_share_minor, 'gift' => (bool) $row->is_gift,
            ];
        }

        // Every return of these orders that refunds, with its pieces: the completed ones in the order they completed.
        $pieces = [];
        $completed = [];
        $open = [];

        // The completed in the order they completed; those not finished after them, in the order they were asked.
        foreach ($this->db->table('sales.return_lines as rl')->join('sales.returns as r', 'r.id', '=', 'rl.return_id')
            ->whereIn('rl.order_id', $orders)->whereIn('r.status', self::REFUNDING)
            ->orderBy('r.completed_at')->orderBy('r.requested_at')->orderBy('r.id')
            ->get(['r.id', 'r.order_id', 'r.status', 'rl.order_line_id', 'rl.quantity', 'rl.received_quantity']) as $row) {
            $pieces[(string) $row->id][(string) $row->order_line_id] = $row->received_quantity === null ? (int) $row->quantity : (int) $row->received_quantity;

            if ($row->status === 'COMPLETED') {
                $completed[(string) $row->order_id][(string) $row->id] = true;
            } else {
                $open[(string) $row->order_id][(string) $row->id] = true;
            }
        }

        $goods = [];

        foreach ($returns as $return) {
            [$id, $order] = [(string) $return->id, (string) $return->order_id];
            $before = [];

            // Each before it: the completed ones, then — for one not finished — those not finished asked before it,
            // so several on one line land on the line's shares as their completions would.
            foreach ([...array_keys($completed[$order] ?? []), ...array_keys($open[$order] ?? [])] as $earlier) {
                if ($earlier === $id) {
                    break;
                }

                foreach ($pieces[$earlier] ?? [] as $line => $count) {
                    $before[$line] = ($before[$line] ?? 0) + $count;
                }
            }

            // The goods alone: the shipping is outside revenue, so it never rides along here — and so what the
            // refund holds beyond the goods is exactly their VAT.
            $refund = ReturnRefunds::of($lines[$order] ?? [], $before, $pieces[$id] ?? [], true, 0);
            $byLine = [];

            // Each line moves on its own pieces alone, so its goods one at a time add up to the return's.
            foreach ($pieces[$id] ?? [] as $line => $count) {
                $byLine[$line] = [
                    'product' => $productOf[$line] ?? '',
                    'goods' => ReturnRefunds::of($lines[$order] ?? [], $before, [$line => $count], true, 0)['goods'],
                ];
            }

            $goods[$id] = ['goods' => $refund['goods'], 'vat' => $refund['refund'] - $refund['goods'], 'lines' => $byLine];
        }

        return $goods;
    }
}
