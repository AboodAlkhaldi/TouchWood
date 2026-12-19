<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

use Carbon\CarbonImmutable;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Sales\Application\Query\OrderDeliveryView;
use Modules\Sales\Application\Query\OrderLines;
use Modules\Sales\Application\Query\OrderShippingView;
use Modules\Sales\Application\Query\Staff\StaffReader;
use Modules\Sales\Domain\Service\OrderStatuses;
use Modules\Sales\Public\Enums\WayToPay;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;

/**
 * Everything an order's PDF draws, from its row (changes-2026-12.md §6.2): its lines, its store's names and currency, its
 * money and its delivery. Shared by the staff's download (`OrderPdfHandler`) and the copy attached to the dealership's
 * email (`SalesOrderDocuments`, §3.5 #3); the caller says whether the customer's email may be shown.
 */
final readonly class OrderPdfViews
{
    public function __construct(
        private OrderLines $lines,
        private StaffReader $reader,
        private PlatformApi $platform,
    ) {}

    /**
     * @param  array<string, mixed>  $order  a `sales.orders` row
     * @param  bool  $withEmail  whether the customer's email is drawn - never once the order's is cleared
     */
    public function of(array $order, bool $withEmail): OrderPdfView
    {
        $currency = (string) $order['currency_code'];
        $money = static fn (mixed $minor): Money => Money::of((int) $minor, $currency);
        $text = static fn (string $column): ?string => ($order[$column] ?? null) === null ? null : (string) $order[$column];
        $at = static fn (?string $moment): ?CarbonImmutable => $moment === null ? null : CarbonImmutable::parse($moment);
        [$lines] = $this->lines->of($order);
        /** @var array<string, mixed> $address */
        $address = json_decode((string) $order['address'], true, 512, JSON_THROW_ON_ERROR);
        $store = $this->platform->store(StoreId::fromString((string) $order['store_id']));
        $held = (int) $order['paid_minor'] - (int) $order['refunded_minor'];
        $payment = OrderStatuses::payment((int) $order['due_minor'], (int) $order['paid_minor'], (int) $order['refunded_minor']);

        return new OrderPdfView(
            (string) $order['store_id'], $store?->name->ar ?? '', $store?->name->en ?? '', $store === null ? 'UTC' : $store->timezone,
            $store?->currencyAbbreviation->ar ?? $currency, $store?->currencyAbbreviation->en ?? $currency,
            (string) $order['number'], CarbonImmutable::parse((string) $order['placed_at']),
            (string) $order['status'], (string) $order['shipment_status'], $payment->value, (string) $order['audience'],
            (string) $order['customer_name'], (string) $order['customer_phone'],
            $withEmail ? $text('customer_email') : null,
            self::words($address['recipientName'] ?? ''), self::words($address['formatted'] ?? ''), OrderPdfHandler::mapLink($address),
            $lines,
            $money($order['gross_subtotal_minor']), $money($order['net_subtotal_minor']), $text('coupon_code'), $money($order['coupon_discount_minor']),
            (int) $order['points_used'], $money($order['points_discount_minor']), $money($order['goods_total_minor']),
            $money($order['shipping_fee_minor']), $money($order['vat_minor']), (int) $order['vat_rate_basis_points'], $money($order['order_total_minor']),
            WayToPay::from((string) $order['way_to_pay']),
            $money($order['paid_minor']), $money(max(0, (int) $order['due_minor'] - $held)), $money($order['refunded_minor']),
            $this->reader->exponent($currency),
            OrderShippingView::feeOpen($order),
            $text('ordered_carrier_ar'), $text('ordered_carrier_en'), $text('carrier_ar'), $text('carrier_en'),
            $text('tracking_number'), $text('tracking_link'), $at($text('shipped_at')),
            extra: new OrderPdfExtra(OrderDeliveryView::of($order), $this->placedBy($order)),
        );
    }

    /**
     * "Placed by <staff>" on an order a staff member placed for the customer (changes-2026-12.md §4.3, §6.2 #1): their name
     * as the reader may see it, an empty string when it is not to be shown ("Our team"), null for the customer's own order.
     *
     * @param  array<string, mixed>  $order
     */
    private function placedBy(array $order): ?string
    {
        if (($order['placed_by'] ?? null) === null) {
            return null;
        }

        $id = strtolower((string) $order['placed_by']);

        return $this->reader->staff([$id])[$id] ?? '';
    }

    private static function words(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
