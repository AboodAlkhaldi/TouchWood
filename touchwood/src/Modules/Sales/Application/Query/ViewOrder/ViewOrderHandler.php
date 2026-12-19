<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\ViewOrder;

use Carbon\CarbonImmutable;
use Modules\Payments\Public\Contracts\PaymentsApi;
use Modules\Payments\Public\Enums\PaymentAudience;
use Modules\Payments\Public\Enums\PaymentMode;
use Modules\Sales\Application\Order\OrderAccess;
use Modules\Sales\Application\Order\OrderRequests;
use Modules\Sales\Application\Order\PackingBox;
use Modules\Sales\Application\Query\OrderDeliveryView;
use Modules\Sales\Application\Query\OrderLines;
use Modules\Sales\Application\Query\OrderShippingView;
use Modules\Sales\Application\Query\Own\OwnReads;
use Modules\Sales\Application\Query\Own\OwnReturnRow;
use Modules\Sales\Application\Query\Staff\EditRow;
use Modules\Sales\Application\Query\Staff\HistoryRow;
use Modules\Sales\Application\Query\Staff\MoneyRow;
use Modules\Sales\Application\Query\Staff\PlacedByView;
use Modules\Sales\Application\Query\Staff\StaffOrderView;
use Modules\Sales\Application\Query\Staff\StaffReader;
use Modules\Sales\Application\Query\Staff\StaffReads;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\OrderNotFound;
use Modules\Sales\Domain\Model\AcceptedTerms;
use Modules\Sales\Domain\Model\OrderDelivery;
use Modules\Sales\Domain\Model\OrderState;
use Modules\Sales\Domain\Model\ReturnState;
use Modules\Sales\Domain\Service\OrderStatuses;
use Modules\Sales\Public\Enums\WayToPay;
use Shared\Application\Authorizer;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;

/**
 * **An order as staff see it** (sales.md §3 ViewOrder): its four machines, its customer by name and the contact
 * it was placed with, its lines and totals, the decision and the cancellation, the shipment, the money
 * recorded, the history, the edits, the ticks, the returns and the transfer documents — staff by name. An
 * order of a store the reader does not cover is no order.
 */
final readonly class ViewOrderHandler
{
    public const string PERMISSION = SalesPermissions::ORDER_VIEW;

    /** Payments' own, for the Online Payments block (payments.md §3, §4.2). */
    public const string ATTEMPTS_PERMISSION = 'payments.payment.view';

    public function __construct(
        private OrderAccess $access,
        private StaffReads $reads,
        private OwnReads $own,
        private OrderLines $lines,
        private StaffReader $reader,
        private PackingBox $box,
        private OrderRequests $requests,
        private PaymentsApi $payments,
        private Authorizer $authorizer,
    ) {}

    /**
     * @throws Unauthorized|OrderNotFound
     */
    public function handle(ViewOrder $query): StaffOrderView
    {
        [$orderId] = $this->access->authorize(self::PERMISSION, $query->orderId);
        $order = $this->reads->order($orderId) ?? throw new OrderNotFound;
        $currency = (string) $order['currency_code'];
        $money = static fn (mixed $minor): Money => Money::of((int) $minor, $currency);
        $at = static fn (mixed $moment): ?CarbonImmutable => $moment === null ? null : CarbonImmutable::parse((string) $moment);
        $records = $this->reads->money($orderId);
        $history = $this->reads->history($orderId);
        $edits = $this->reads->edits($orderId);
        $ticks = $this->reads->ticks($orderId);
        $names = $this->reader->staff([
            $order['decided_by'] === null ? null : (string) $order['decided_by'], $order['cancelled_by'] === null ? null : (string) $order['cancelled_by'],
            $order['placed_by'] === null ? null : (string) $order['placed_by'], $order['terms_confirmed_by'] === null ? null : (string) $order['terms_confirmed_by'],
            ...array_map(static fn (array $row): ?string => $row['recorded_by'] === null ? null : (string) $row['recorded_by'], $records),
            ...array_map(static fn (array $row): ?string => $row['voided_by'] === null ? null : (string) $row['voided_by'], $records),
            ...array_map(static fn (array $row): ?string => $row['by'] === null ? null : (string) $row['by'], $history),
            ...array_map(static fn (array $row): string => (string) $row['by'], $edits),
            ...array_map(static fn (array $row): string => (string) $row['ticked_by'], $ticks),
        ]);
        $name = static fn (mixed $id): ?string => $id === null ? null : ($names[strtolower((string) $id)] ?? null);
        [$lines, , $counting] = $this->lines->of($order);
        $wired = (bool) $order['wired'];
        $payment = OrderStatuses::payment((int) $order['due_minor'], (int) $order['paid_minor'], (int) $order['refunded_minor']);
        /** @var array<string, mixed> $address */
        $address = json_decode((string) $order['address'], true, 512, JSON_THROW_ON_ERROR);
        [$customer, $mayView] = $this->reader->customer((string) $order['customer_id']);
        $store = StoreId::fromString((string) $order['store_id']);
        $missing = (int) $order['due_minor'] - (int) $order['paid_minor'] + (int) $order['refunded_minor'];
        $request = $this->requests->live($orderId, $missing);
        $inProgress = $missing > 0 && $this->payments->paymentOpen($orderId);
        $documents = $this->reads->transferDocuments($orderId);
        $firstUpload = $documents === [] ? null : CarbonImmutable::parse((string) $documents[0]['uploaded_at']);

        return new StaffOrderView(
            $orderId, (string) $order['number'], (string) $order['store_id'], CarbonImmutable::parse((string) $order['placed_at']),
            $customer,
            (string) $order['customer_name'],
            $order['customer_email'] === null || ! $mayView ? null : (string) $order['customer_email'], (string) $order['customer_phone'],
            (string) $order['audience'], (string) $order['status'], (string) $order['shipment_status'], $payment,
            OrderStatuses::customer((string) $order['status'], (string) $order['shipment_status'], $payment, OrderDeliveryView::of($order)->byDealership), WayToPay::from((string) $order['way_to_pay']),
            (bool) $order['may_ship_unpaid'], $at($order['short_of_stock_at']), $lines,
            $money($order['gross_subtotal_minor']), $money($order['net_subtotal_minor']), $order['coupon_code'] === null ? null : (string) $order['coupon_code'],
            $money($order['coupon_discount_minor']), (int) $order['points_used'], $money($order['points_discount_minor']), $money($order['goods_total_minor']),
            $money($order['shipping_fee_minor']), $money($order['vat_minor']), $money($order['order_total_minor']), $money($order['due_minor']),
            $money($order['paid_minor']), $money($order['refunded_minor']), $address,
            $name($order['decided_by']), $at($order['decided_at']), $order['decision_reason'] === null ? null : (string) $order['decision_reason'],
            $order['cancel_reason'] === null ? null : (string) $order['cancel_reason'], $order['cancel_other'] === null ? null : (string) $order['cancel_other'],
            $name($order['cancelled_by']), $at($order['cancelled_at']),
            $order['carrier_en'] === null ? null : (string) $order['carrier_en'], $order['tracking_number'] === null ? null : (string) $order['tracking_number'],
            $at($order['shipped_at']), $at($order['delivered_at']), $at($order['return_deadline_at']), $at($order['came_back_at']),
            array_map(static fn (array $row): MoneyRow => new MoneyRow(
                (string) $row['id'], (string) $row['kind'], $money($row['amount_minor']), (string) $row['way'],
                $row['reference'] === null ? null : (string) $row['reference'], $row['note'] === null ? null : (string) $row['note'],
                (string) $row['happened_on'], $name($row['recorded_by']), CarbonImmutable::parse((string) $row['recorded_at']),
                $name($row['voided_by']), $at($row['voided_at']), $row['void_reason'] === null ? null : (string) $row['void_reason'],
                (bool) $row['is_test'], (bool) $row['mismatch'],
            ), $records),
            array_map(static function (array $row) use ($name): HistoryRow {
                /** @var array<string, mixed> $detail */
                $detail = json_decode((string) $row['detail'], true, 512, JSON_THROW_ON_ERROR);

                return new HistoryRow((string) $row['kind'], CarbonImmutable::parse((string) $row['at']), $name($row['by']), $row['edit_id'] === null ? null : (string) $row['edit_id'], $detail);
            }, $history),
            array_map(static fn (array $row): EditRow => new EditRow((string) $row['id'], (string) $row['reason'], $name($row['by']), CarbonImmutable::parse((string) $row['at'])), $edits),
            array_map(static fn (array $row): array => ['variantId' => (string) $row['variant_id'], 'by' => $name($row['ticked_by']), 'at' => CarbonImmutable::parse((string) $row['ticked_at'])], $ticks),
            array_map(static fn (array $return): OwnReturnRow => new OwnReturnRow(
                (string) $return['id'], (string) $return['status'], CarbonImmutable::parse((string) $return['requested_at']),
                $return['refund_due_minor'] === null ? null : $money($return['refund_due_minor']),
                $return['status'] === ReturnState::REFUSED && $return['staff_reason'] !== null ? (string) $return['staff_reason'] : null,
            ), $this->own->returns($orderId)),
            array_map(static fn (array $row): array => ['mediaId' => (string) $row['media_id'], 'position' => (int) $row['position'], 'uploadedAt' => CarbonImmutable::parse((string) $row['uploaded_at'])], $documents),
            $this->reader->exponent($currency),
            $wired,
            $wired ? $counting : [],
            OrderShippingView::of($order),
            $this->box->of((string) $order['store_id'], $lines),
            (bool) $order['is_test'],
            $firstUpload !== null && OrderStatuses::transferOverdue((string) $order['way_to_pay'], (bool) $order['is_test'], (int) $order['due_minor'], (int) $order['paid_minor'] - (int) $order['refunded_minor'], $firstUpload, $this->payments->transferCheckHours($store), CarbonImmutable::now()),
            $this->mayReadAttempts($store) ? $this->payments->attempts($orderId) : null,
            $request,
            $inProgress,
            $missing > 0 && $request === null && ! $inProgress && $order['money_to'] !== OrderDelivery::TO_DEALERSHIP && $this->requestable($order, $store),
            self::terms($order),
            OrderDeliveryView::of($order),
            $order['placed_by'] === null ? null : new PlacedByView($name($order['placed_by']), (string) $order['placed_note'], $name($order['terms_confirmed_by'])),
        );
    }

    /**
     * The terms the order was placed under (flags-2026-11.md S3.3, F16); none on an order from before the tick.
     *
     * @param  array<string, mixed>  $order
     */
    private static function terms(array $order): ?AcceptedTerms
    {
        if ($order['terms_policy_id'] === null) {
            return null;
        }

        return new AcceptedTerms(
            (string) $order['terms_policy_id'], (int) $order['terms_version'], CarbonImmutable::parse((string) $order['terms_accepted_at']),
            $order['returns_policy_id'] === null ? null : (string) $order['returns_policy_id'], $order['returns_version'] === null ? null : (int) $order['returns_version'],
        );
    }

    private function mayReadAttempts(StoreId $store): bool
    {
        $covered = $this->authorizer->storesWith(self::ATTEMPTS_PERMISSION);

        return $covered === null || in_array($store->value, array_map(static fn (StoreId $one): string => $one->value, $covered), true);
    }

    /**
     * What `RequestOrderPayment` asks of the order itself: an individual's or a company's (changes-2026-12.md §1.2 #6),
     * its fee set, in the gateway's mode.
     *
     * @param  array<string, mixed>  $order
     */
    private function requestable(array $order, StoreId $store): bool
    {
        if ((bool) $order['shipping_fee_pending'] || in_array($order['status'], [OrderState::CANCELLED, OrderState::REJECTED, OrderState::UNDELIVERED], true)) {
            return false;
        }

        $gateway = $this->payments->availability($store, $order['audience'] === OrderState::AUDIENCE_PUBLIC ? PaymentAudience::Individual : PaymentAudience::Company);

        return $gateway->available && $gateway->mode === ((bool) $order['is_test'] ? PaymentMode::Test : PaymentMode::Live);
    }
}
