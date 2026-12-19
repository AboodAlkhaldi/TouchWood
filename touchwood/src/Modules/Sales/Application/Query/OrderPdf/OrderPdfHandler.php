<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Dto\AuditChanges;
use Modules\Platform\Public\Dto\AuditEntryDto;
use Modules\Sales\Application\Order\OrderAccess;
use Modules\Sales\Application\Query\Staff\StaffReader;
use Modules\Sales\Application\Query\Staff\StaffReads;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\OrderNotFound;
use Shared\Application\Unauthorized;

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
        private StaffReader $reader,
        private OrderPdfViews $views,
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
        $order = $this->reads->order($orderId) ?? throw new OrderNotFound;
        // The email as ViewOrder shows it: only to staff who may view this customer, and never once it is cleared.
        [, $mayView] = $this->reader->customer((string) $order['customer_id']);
        $view = $this->views->of($order, $mayView);
        $content = $this->renderer->render($view, $locale);

        $this->platform->recordAudit(new AuditEntryDto('sales.order.pdf_downloaded', 'sales.order', $orderId, $view->storeId, AuditChanges::none()->changed('language', null, $locale)));

        return new OrderPdfFile('order-'.$view->number.'.pdf', $content);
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
}
