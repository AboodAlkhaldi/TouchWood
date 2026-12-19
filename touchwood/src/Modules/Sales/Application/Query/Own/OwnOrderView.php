<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Own;

use DateTimeImmutable;
use Modules\Sales\Application\Query\OrderDeliveryView;
use Modules\Sales\Application\Query\OrderShippingView;
use Modules\Sales\Public\Enums\CustomerOrderStatus;
use Modules\Sales\Public\Enums\PaymentStatus;
use Modules\Sales\Public\Enums\WayToPay;
use Shared\Domain\ValueObject\Money;

/**
 * The customer's own order (sales.md §3 ViewOwnOrder): its lines as sold, its totals, the one status they see
 * and the payment's, how it ships, the address it goes to, its returns and transfer documents, and what they
 * may still do — cancel, ask a return, upload a document. Known by its number.
 */
final readonly class OwnOrderView
{
    /**
     * @param  array<string, mixed>  $address  as placed (or as staff last set it): label, recipient name, fields, the map point, formatted
     * @param  list<OrderLineView>  $lines
     * @param  list<OwnReturnRow>  $returns
     */
    public function __construct(
        /** Carried to act on the order (cancel, ask a return, upload a document), never shown. */
        public string $orderId,
        public string $number,
        public string $storeId,
        public DateTimeImmutable $placedAt,
        public CustomerOrderStatus $status,
        public PaymentStatus $payment,
        public WayToPay $wayToPay,
        public array $lines,
        public Money $grossSubtotal,
        public Money $netSubtotal,
        public ?string $couponCode,
        public Money $couponDiscount,
        public int $pointsUsed,
        public Money $pointsDiscount,
        public Money $goodsTotal,
        public Money $shipping,
        public Money $vat,
        public Money $total,
        public Money $due,
        public Money $paid,
        public Money $refunded,
        public string $shipment,
        public ?string $carrier,
        public ?string $trackingNumber,
        public ?DateTimeImmutable $shippedAt,
        public ?DateTimeImmutable $deliveredAt,
        public ?DateTimeImmutable $returnDeadline,
        public array $address,
        /** The number the courier calls: the account's verified phone as placed (access.md amendment 89). */
        public string $contactPhone,
        public array $returns,
        public int $transferDocuments,
        public bool $mayCancel,
        public bool $mayReturn,
        public bool $mayUploadTransferDocument,
        /** The currency's exponent, to show the amounts. */
        public int $exponent,
        /** The carriers ordered and shipped with, the tracking link, the fee still to be set (§9.5 #11; gap 6.7). */
        public ?OrderShippingView $shippingDetail = null,
        public bool $isTest = false,
        /** The request open on it, shown as "Pay the remaining ..."; null with none: the request's page says the link has ended. */
        public ?OwnPaymentRequest $paymentRequest = null,
        /** A payment on it is open: the page says so, and `mayCancel` is false until it is answered. */
        public bool $paymentBeingConfirmed = false,
        /** When staff approved it (or turned it down): the stepper's time for Approved (shop-design.md §15.2). */
        public ?DateTimeImmutable $decidedAt = null,
        /** The points it earns, added at delivery (§15.2): none for an order that ended without its goods. */
        public int $pointsEarned = 0,
        /** @var array<string, array<string, array<string, string>>> product id => its card photo's sizes, for the lines (§15.2) */
        public array $photos = [],
        /** By carriers or a dealership, the dealership and its phones, who receives the money (changes-2026-12.md §3.4). */
        public ?OrderDeliveryView $delivery = null,
    ) {}
}
