<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

use DateTimeImmutable;
use Modules\Sales\Application\Query\Own\OrderLineView;
use Modules\Sales\Public\Enums\WayToPay;
use Shared\Domain\ValueObject\Money;

/**
 * Everything the order's PDF carries (changes-2026-12.md §6.2; sales.md §3 `OrderPdf`), in both languages so
 * the language picked at download reads from it: store, number, dates, the four states, the contact (the email
 * only while the order keeps one: an anonymized customer's is cleared), the address and its map link, the
 * lines with their codes, every total, the money, the delivery. Staff's facts: prices and codes included.
 */
final readonly class OrderPdfView
{
    /**
     * @param  list<OrderLineView>  $lines
     */
    public function __construct(
        public string $storeId,
        public string $storeNameAr,
        public string $storeNameEn,
        public string $timezone,
        public string $currencyLettersAr,
        public string $currencyLettersEn,
        public string $number,
        public DateTimeImmutable $placedAt,
        public string $status,
        public string $shipment,
        public string $payment,
        public string $audience,
        public string $contactName,
        public string $contactPhone,
        public ?string $contactEmail,
        public string $recipientName,
        public string $address,
        /** `https://www.google.com/maps?q=<lat>,<lng>` when the address snapshot holds a pin. */
        public ?string $mapLink,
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
        public int $vatRateBasisPoints,
        public Money $total,
        public WayToPay $wayToPay,
        public Money $paid,
        public Money $due,
        public Money $refunded,
        public int $exponent,
        /** No carrier served the place: the fee is still to be set by staff. */
        public bool $shippingFeePending,
        public ?string $orderedCarrierAr,
        public ?string $orderedCarrierEn,
        /** The carrier it shipped with; null until it ships. */
        public ?string $carrierAr,
        public ?string $carrierEn,
        public ?string $trackingNumber,
        public ?string $trackingLink,
        public ?DateTimeImmutable $shippedAt,
        /** The customer's own words on the order; null when it holds none (no such field is stored yet). */
        public ?string $customerNote = null,
        public ?OrderPdfExtra $extra = null,
    ) {}
}
