<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Order;

use Brick\Math\Exception\MathException;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use LogicException;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Dto\AuditChanges;
use Modules\Platform\Public\Dto\AuditEntryDto;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\InvalidOrderChange;
use Modules\Sales\Domain\Exception\InvalidSalesAttribute;
use Modules\Sales\Domain\Exception\MoneyComesToStore;
use Modules\Sales\Domain\Exception\MoneyGoesToDealership;
use Modules\Sales\Domain\Exception\NoDealership;
use Modules\Sales\Domain\Exception\OrderNotFound;
use Modules\Sales\Domain\Exception\RefundTooLarge;
use Modules\Sales\Domain\Model\MoneyRecord;
use Modules\Sales\Domain\Model\OrderDelivery;
use Modules\Sales\Domain\Repository\MoneyRecords;
use Modules\Sales\Domain\Repository\Orders;
use Modules\Sales\Public\Events\PaymentRecorded;
use Modules\Sales\Public\Events\RefundRecorded;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\MoneyException;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Outbox\Outbox;

/**
 * A payment or a refund staff record by hand (sales.md §1.9): **a payment is always the whole balance
 * still owed** — due less what is held, filled in by Sales, never typed (owner, 2026-10-27: no partial
 * payments) — refused when nothing is owed; a refund's amount is typed, in the order's own currency; the way — a bank transfer, or "other" with a note (online is stage 7's, through Payments) — a
 * reference, the day the money moved (not after today in the store's own time), and the form's request
 * id: **pressing twice records once**. What staff type — the reference, the note — is audited as written
 * only. A refund never above what the order holds (paid less refunded). Under the order's lock;
 * in its history; audited.
 *
 * **An order whose money goes to its dealership** (`money_to = DEALERSHIP`; changes-2026-12.md §3.6, owner 2026-12-17,
 * R2-10 (a), R2-11 (a), P25) takes only the way `DEALERSHIP`, and an order whose money comes to us never takes it:
 * "Paid to the dealership" - an amount staff type, the balance owed to start with and never above it, the day and a
 * note - settles what is due as a payment does, for every rule that reads paid and due; "Refund through the dealership"
 * is a refund settled between the customer and the dealership. Both wait for a dealership to be assigned. Neither is
 * money we received or sent: no message tells the customer we did (no `PaymentRecorded` / `RefundRecorded`), and the
 * reports keep them apart by their way.
 */
final readonly class MoneyRecording
{
    public const string PERMISSION = SalesPermissions::PAYMENT_RECORD;

    /** The ways staff record by hand; `ONLINE` is Payments' own (stage 7). */
    public const array WAYS = ['BANK_TRANSFER', 'OTHER'];

    /** Paid to the order's dealership, or refunded through it (changes-2026-12.md §3.6): the only way of such an order. */
    public const string DEALERSHIP = 'DEALERSHIP';

    public function __construct(
        private Orders $orders,
        private MoneyRecords $records,
        private PlatformApi $platform,
        private ConnectionInterface $db,
        private Outbox $outbox,
        private OrderRequests $requests,
    ) {}

    /**
     * The order and the staff member as `OrderAccess::authorize` answered them, under `PERMISSION`. A
     * payment's amount is the balance owed under the order's lock (`$amount` null); a refund's is given - and so is a
     * payment to the dealership's, never above the balance owed.
     *
     * @return string the record's id — the one already made, for a form sent twice
     *
     * @throws InvalidSalesAttribute|InvalidOrderChange|OrderNotFound|RefundTooLarge|MoneyGoesToDealership|MoneyComesToStore|NoDealership
     */
    public function record(string $kind, string $orderId, string $staffId, ?string $amount, string $way, ?string $reference, ?string $note, string $happenedOn, string $requestId, ?string $shown = null): string
    {
        $way = strtoupper(trim($way));
        $reference = self::optional($reference, 100, 'reference');
        $note = self::optional($note, 500, 'note');
        $request = Str::isUuid(trim($requestId)) ? strtolower(trim($requestId)) : throw new InvalidSalesAttribute('request', 'a form id');

        $toDealership = $way === self::DEALERSHIP;

        if (! $toDealership && ! in_array($way, self::WAYS, true)) {
            throw new InvalidSalesAttribute('way', 'a bank transfer or other');
        }

        if ($way === 'OTHER' && $note === null) {
            throw new InvalidSalesAttribute('note', 'what the other way was');
        }

        return $this->db->transaction(function () use ($kind, $orderId, $staffId, $amount, $way, $reference, $note, $happenedOn, $request, $shown, $toDealership): string {
            $order = $this->orders->lock($orderId) ?? throw new OrderNotFound;
            $made = $this->records->byRequest($kind, $request);

            if ($made !== null) {
                return $made->orderId === $order->id ? $made->id : throw new InvalidSalesAttribute('request', 'a form of another order');
            }

            // Who receives the order's money decides the way (changes-2026-12.md §3.6): the dealership's, once one is assigned (P25).
            $dealershipOrder = $order->delivery?->moneyTo === OrderDelivery::TO_DEALERSHIP;

            if ($dealershipOrder !== $toDealership) {
                throw $dealershipOrder ? new MoneyGoesToDealership : new MoneyComesToStore;
            }

            if ($toDealership && $order->delivery?->partnerId === null) {
                throw new NoDealership;
            }

            // A payment by hand waits for one in progress, and ends the order's open request (payments.md §1.5).
            if ($kind === MoneyRecord::PAYMENT) {
                $this->requests->free($order->id);
                $this->requests->withdrawn($order->id);
            }

            $currency = $this->platform->currency($order->currencyCode) ?? throw new LogicException("The order's currency {$order->currencyCode} is not known.");
            $day = self::day($happenedOn, $this->platform->store(StoreId::fromString($order->storeId))->timezone ?? 'UTC');
            // A payment: the whole balance still owed, worked out under the lock; nothing owed, nothing to record.
            $owed = $order->due - $order->held();
            $money = $kind === MoneyRecord::PAYMENT && ! $toDealership
                ? ($owed > 0 ? Money::of($owed, $order->currencyCode) : throw new InvalidOrderChange)
                : self::amount($amount ?? '', $order->currencyCode, $currency->exponent);

            // Paid to the dealership: what it confirmed, up to the balance owed - nothing owed, nothing to mark.
            if ($kind === MoneyRecord::PAYMENT && $toDealership && ($owed <= 0 || $money->minorUnits > $owed)) {
                throw $owed <= 0 ? new InvalidOrderChange : new InvalidSalesAttribute('amount', 'at most what is owed');
            }

            // The balance the screen showed, when it says: an edit or a refund meanwhile changed it - shown again,
            // never recorded against a transfer of another amount.
            if ($shown !== null && ! self::amount($shown, $order->currencyCode, $currency->exponent)->equals($money)) {
                throw new InvalidOrderChange;
            }

            if ($kind === MoneyRecord::REFUND && $money->minorUnits > $order->held()) {
                throw new RefundTooLarge;
            }

            $now = CarbonImmutable::now();
            $id = strtolower((string) Str::ulid());
            try {
                $this->records->add(new MoneyRecord($kind, $id, $order->id, $order->storeId, $order->currencyCode, $money->minorUnits, $way, $reference, $note, $day, $request, $staffId, $now, false, $order->isTest));
            } catch (QueryException $taken) {
                // The same form id sent for another order at the same moment: the unique index decided.
                throw $taken->getCode() === '23505' && str_contains($taken->getMessage(), '_request') ? new InvalidSalesAttribute('request', 'a form of another order') : $taken;
            }
            $kind === MoneyRecord::PAYMENT ? $this->orders->moveMoney($order->id, $money->minorUnits, 0) : $this->orders->moveMoney($order->id, 0, $money->minorUnits);

            // Money we received or sent is told to the customer; a dealership's is settled between them (§3.6).
            if (! $toDealership) {
                $this->outbox->record($kind === MoneyRecord::PAYMENT
                    ? new PaymentRecorded((string) Str::uuid(), $id, $order->id, $order->storeId, $order->customerId, $now)
                    : new RefundRecorded((string) Str::uuid(), $id, $order->id, $order->storeId, $order->customerId, $now));
            }

            $historyKind = $kind === MoneyRecord::PAYMENT ? 'PAYMENT_RECORDED' : 'REFUND_RECORDED';
            $this->orders->recordHistory($order->id, $order->storeId, $historyKind, null, $staffId, $now, ['recordId' => $id, 'amount' => $money->minorUnits, 'way' => $way]);
            $this->platform->recordAudit(new AuditEntryDto('sales.'.strtolower($kind).'.recorded', 'sales.'.strtolower($kind), $id, $order->storeId, AuditChanges::none()
                ->changed('order_id', null, $order->id)->changed('amount_minor', null, $money->minorUnits)->changed('way', null, $way)
                ->changed('happened_on', null, $day->format('Y-m-d'))->personal('reference')->personal('note')));

            return $id;
        }, 3);
    }

    /** The most one record may hold, in the smallest unit — far above any order, far below what a column holds. */
    public const int MOST = 1_000_000_000_000;

    /** @throws InvalidSalesAttribute */
    private static function amount(string $amount, string $currency, int $exponent): Money
    {
        try {
            $money = Money::fromDecimal(trim($amount), $currency, $exponent);
        } catch (MoneyException|MathException) {
            throw new InvalidSalesAttribute('amount', "an amount with at most {$exponent} decimals");
        }

        return $money->isPositive() && $money->minorUnits <= self::MOST ? $money : throw new InvalidSalesAttribute('amount', 'above 0, within reason');
    }

    /**
     * The day the money moved, not after today in the store's own time.
     *
     * @throws InvalidSalesAttribute
     */
    private static function day(string $day, string $timezone): CarbonImmutable
    {
        $parsed = preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($day)) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d', trim($day)) : null;

        if (! $parsed instanceof CarbonImmutable || $parsed->format('Y-m-d') !== trim($day) || $parsed->format('Y-m-d') > CarbonImmutable::now($timezone)->format('Y-m-d')) {
            throw new InvalidSalesAttribute('date', 'a day, not after today');
        }

        return $parsed;
    }

    /** @throws InvalidSalesAttribute */
    private static function optional(?string $text, int $most, string $field): ?string
    {
        $value = $text === null ? '' : trim($text);

        if (mb_strlen($value) > $most) {
            throw new InvalidSalesAttribute($field, "at most {$most} characters");
        }

        return $value === '' ? null : $value;
    }
}
