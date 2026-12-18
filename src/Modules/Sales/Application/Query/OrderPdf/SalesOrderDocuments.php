<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

use InvalidArgumentException;
use Modules\Sales\Application\Query\Staff\StaffReads;
use Modules\Sales\Public\Contracts\OrderDocuments;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * `OrderDocuments` (sales.md §2.6): the order's PDF for the dealership's email (changes-2026-12.md §3.5 #3, P11), drawn by
 * the same renderer as staff's download. The order must be of the store the caller named.
 */
final readonly class SalesOrderDocuments implements OrderDocuments
{
    public function __construct(
        private StaffReads $reads,
        private OrderPdfViews $views,
        private OrderPdfRenderer $renderer,
    ) {}

    public function orderPdf(StoreId $store, string $orderId, string $locale): ?string
    {
        $order = Ulids::valid($orderId) ? $this->reads->order(strtolower($orderId)) : null;

        if ($order === null) {
            return null;
        }

        if (strtolower((string) $order['store_id']) !== $store->value) {
            throw new InvalidArgumentException('The order is not of the store named.');
        }

        return $this->renderer->render($this->views->of($order, true), $locale === 'en' ? 'en' : 'ar');
    }
}
