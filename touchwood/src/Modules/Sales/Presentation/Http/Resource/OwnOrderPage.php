<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Modules\Platform\Public\Dto\MoneyData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * S8 - an order of the customer's (sales.md §4.1): the status they see and its timeline, the payment in plain words
 * (never "paid x of y"), the lines and totals, the address and way to pay, the shipment, Cancel, the returns, Buy Again.
 * Every amount the server's; a total line with nothing in it is null.
 */
#[TypeScript]
final class OwnOrderPage extends Data
{
    /**
     * @param  list<OwnLineData>  $lines
     * @param  list<OwnReturnRowData>  $returns
     */
    public function __construct(
        public string $number,
        public string $placedAt,
        public string $status,
        public string $payment,
        public MoneyData $owed,
        public MoneyData $refundDue,
        public array $lines,
        public MoneyData $subtotal,
        public ?MoneyData $savings,
        public ?string $couponCode,
        public ?MoneyData $coupon,
        public int $pointsUsed,
        public ?MoneyData $points,
        public MoneyData $shipping,
        public MoneyData $vat,
        public MoneyData $total,
        public string $recipientName,
        public string $contactPhone,
        public string $address,
        public string $wayToPay,
        public ?BankData $bank,
        public int $receipts,
        public bool $mayUpload,
        public string $shipment,
        /** The carrier it shipped with, else the one ordered with, in the customer's language (gap 6.7). */
        public ?string $carrier,
        public ?string $trackingNumber,
        public ?string $shippedAt,
        public ?string $deliveredAt,
        public ?string $returnDeadline,
        public array $returns,
        public bool $mayCancel,
        public bool $mayReturn,
        public string $storeTimezone,
        /** The full tracking link: Track is shown only with one (§9.5 #3). */
        public ?string $trackingLink = null,
        /** No carrier served the place: "Shipping: to be confirmed", the total before shipping (§9.5 #2). */
        public bool $shippingPending = false,
        /** A test order: a Note says no real money is taken (payments.md §1.6, Q10). */
        public bool $isTest = false,
        /** The request open on it: a Note with Pay Now (payments.md §4.2, Q11). */
        public ?OwnRequestData $paymentRequest = null,
        /** A payment on it is open: said on the page, and `mayCancel` is false until it is answered. */
        public bool $paymentBeingConfirmed = false,
        /** The stepper's time for Approved (shop-design.md §15.2). */
        public ?string $approvedAt = null,
        /** The points it earns, added at delivery (§15.2). */
        public int $pointsEarned = 0,
        /** A dealership order's dealership and phones, or to be arranged; the fee agreed (changes-2026-12.md §3.4); null by carriers. */
        public ?OrderDeliveryData $delivery = null,
    ) {}
}
