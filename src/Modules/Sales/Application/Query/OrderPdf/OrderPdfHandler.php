<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

use Carbon\CarbonImmutable;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Dto\AuditChanges;
use Modules\Platform\Public\Dto\AuditEntryDto;
use Modules\Sales\Application\Order\OrderAccess;
use Modules\Sales\Application\Query\OrderDeliveryView;
use Modules\Sales\Application\Query\OrderLines;
use Modules\Sales\Application\Query\OrderShippingView;
use Modules\Sales\Application\Query\Staff\StaffReader;
use Modules\Sales\Application\Query\Staff\StaffReads;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\OrderNotFound;
use Modules\Sales\Domain\Service\OrderStatuses;
use Modules\Sales\Public\Enums\WayToPay;
use Shared\Application\Unauthorized;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;

/**
 * **An order's PDF** (changes-2026-12.md §6; sales.md §3 `OrderPdf`): the order with everything on it - the codes,
 * the prices, the contact, the delivery - drawn in the language picked at download, by staff who view the orders
 * of its store, as `PrintOrder`. Made on each press and never stored; **each download is audited** with its
 * language (pick P22): it carries a customer's details, so the log says who took it and when.
 */
final readonly class OrderPdfHandler
{
    public const string PERMISSION = SalesPermissions::ORDER_VIEW;

    public function __construct(
        private OrderAccess $access,
        private StaffReads $reads,
        private OrderLines $lines,
        private StaffReader $reader,
        private PlatformApi $platform,
        private OrderPdfRenderer $renderer,
    ) {}

    /**
     * @throws Unauthorized|OrderNotFound
     */
    public function handle(OrderPdf $query): OrderPdfFile
    {
        [$orderId] = $this->access->authorize(self::PERMISSION, $query->orderId);
        $locale = $query->language === 'en' ? 'en' : 'ar';
        $view = $this->view($orderId);
        $content = $this->renderer->render($view, $locale);

        $this->platform->recordAudit(new AuditEntryDto('sales.order.pdf_downloaded', 'sales.order', $orderId, $view->storeId, AuditChanges::none()->changed('language', null, $locale)));

        return new OrderPdfFile('order-'.$view->number.'.pdf', $content);
    }

    /**
     * The one read: the order's row, its lines and who it may be shown to.
     *
     * @throws OrderNotFound
     */
    private function view(string $orderId): OrderPdfView
    {
        $order = $this->reads->order($orderId) ?? throw new OrderNotFound;
        $currency = (string) $order['currency_code'];
        $money = static fn (mixed $minor): Money => Money::of((int) $minor, $currency);
        $text = static fn (string $column): ?string => ($order[$column] ?? null) === null ? null : (string) $order[$column];
        $at = static fn (?string $moment): ?CarbonImmutable => $moment === null ? null : CarbonImmutable::parse($moment);
        [$lines] = $this->lines->of($order);
        /** @var array<string, mixed> $address */
        $address = json_decode((string) $order['address'], true, 512, JSON_THROW_ON_ERROR);
        // The email as ViewOrder shows it: only to staff who may view this customer, and never once it is cleared.
        [, $mayView] = $this->reader->customer((string) $order['customer_id']);
        $store = $this->platform->store(StoreId::fromString((string) $order['store_id']));
        $held = (int) $order['paid_minor'] - (int) $order['refunded_minor'];
        $payment = OrderStatuses::payment((int) $order['due_minor'], (int) $order['paid_minor'], (int) $order['refunded_minor']);

        return new OrderPdfView(
            (string) $order['store_id'], $store?->name->ar ?? '', $store?->name->en ?? '', $store === null ? 'UTC' : $store->timezone,
            $store?->currencyAbbreviation->ar ?? $currency, $store?->currencyAbbreviation->en ?? $currency,
            (string) $order['number'], CarbonImmutable::parse((string) $order['placed_at']),
            (string) $order['status'], (string) $order['shipment_status'], $payment->value, (string) $order['audience'],
            (string) $order['customer_name'], (string) $order['customer_phone'],
            $mayView ? $text('customer_email') : null,
            self::words($address['recipientName'] ?? ''), self::words($address['formatted'] ?? ''), self::mapLink($address),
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
            extra: new OrderPdfExtra(OrderDeliveryView::of($order)),
        );
    }

    /**
     * Google Maps' link to the pin the address snapshot holds (`latitude` and `longitude`, together or not at all).
     *
     * @param  array<string, mixed>  $address
     */
    public static function mapLink(array $address): ?string
    {
        $latitude = $address['latitude'] ?? null;
        $longitude = $address['longitude'] ?? null;

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        return 'https://www.google.com/maps?q='.self::coordinate((float) $latitude).','.self::coordinate((float) $longitude);
    }

    private static function coordinate(float $value): string
    {
        return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
    }

    private static function words(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
