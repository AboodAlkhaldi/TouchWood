<?php

declare(strict_types=1);

namespace Modules\Sales\Public\Contracts;

use DateTimeImmutable;
use Modules\Sales\Public\Dto\DealershipMoneyDto;
use Modules\Sales\Public\Dto\MoneyDayDto;
use Modules\Sales\Public\Dto\MoneyDaysDto;
use Modules\Sales\Public\Dto\MoneyRecordMessageDto;
use Modules\Sales\Public\Dto\OrderMessageDto;
use Modules\Sales\Public\Dto\ProductNetSalesPageDto;
use Modules\Sales\Public\Dto\ProductSalesPageDto;
use Modules\Sales\Public\Dto\ProductSalesTotalsDto;
use Modules\Sales\Public\Dto\ReturnMessageDto;
use Modules\Sales\Public\Dto\RevenueDayDto;
use Modules\Sales\Public\Dto\SalesCountsDto;
use Modules\Sales\Public\Dto\TransfersWaitingDto;
use Modules\Sales\Public\Enums\MoneyScope;
use Shared\Domain\ValueObject\StoreId;

/**
 * What Sales offers Ops (sales.md §2.5; ops.md §1.5, §1.11, §2.3) — its own contract, apart from `SalesApi`
 * (Feedback's). Reads only, with no permission of their own: the caller asks who may see them. Ids in, DTOs
 * out; amounts in the order's or the store's currency, never converted.
 *
 * **Whose money** (changes-2026-12.md §3.8, owner 2026-12-17): the reads of orders and money the dashboard and the
 * daily report use take a `MoneyScope` - every order (`All`, the default: what they always read), the orders whose money
 * comes to us (`Site`) or those whose money goes to a dealership (`Dealerships`); Site and Dealerships add up to All.
 * Money a dealership was paid, or refunded through it, is recorded by the way `DEALERSHIP` (sales.md §1.9): never money
 * we received, it is only ever on a Dealerships order.
 */
interface SalesReports
{
    /**
     * **An order as its messages need it**: number, state, lines and totals as sold (or as edited), way to
     * pay, carrier and number, where it goes (the recipient and the address formatted), the reasons staff
     * gave — names and values in `locale` (`ar`; anything else reads as English). Null for none. The
     * tracking link comes with stage 7's Shipping. For a dealership's email (changes-2026-12.md §3.5 #3) also: each
     * line's code and price of one, the dealership's partner id, who receives the money, the payment status and what
     * is still due, the moment it was placed, the contact as the order keeps it and the map link to the address's pin.
     */
    public function orderForMessage(string $orderId, string $locale): ?OrderMessageDto;

    /** **A return as its messages need it**: its order's number, state, the store's words when refused, the refund once completed. Null for none. */
    public function returnForMessage(string $returnId): ?ReturnMessageDto;

    /**
     * **A payment or a refund as its message needs it** (ops.md C9b, C10; the owner's go 2026-10-31): the
     * record `PaymentRecorded` or `RefundRecorded` names (`moneyRecordId`) — which it is, its order and
     * number, the amount and way, the day, whether it was voided since, and whether its order is a test order. Null for none.
     */
    public function moneyRecordForMessage(string $moneyRecordId): ?MoneyRecordMessageDto;

    /**
     * **The daily report's orders** (ops.md §1.11 item 2) from `from` up to `to` (not included): placed —
     * individuals and companies apart — and of those the ones that count as sales; cancelled, rejected,
     * come back. One query.
     */
    public function counts(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, MoneyScope $scope = MoneyScope::All): SalesCountsDto;

    /**
     * **The money moved** (ops.md §1.11 item 3), by the day it moved (`happened_on`, the store's own days)
     * from `fromDay` to `toDay`, both included — payments in and refunds out, by way; voided records never.
     * Two queries. The days are the store's own: pass each as its date there (only the date is read).
     */
    public function moneyOn(StoreId $store, DateTimeImmutable $fromDay, DateTimeImmutable $toDay, MoneyScope $scope = MoneyScope::All): MoneyDaysDto;

    /**
     * **The money moved, day by day** (ops.md §1.10, the Excel "Money received" sheet): as `moneyOn`, but one
     * row per day with anything in it, from `fromDay` to `toDay` both included, oldest first — each day's
     * payments in and refunds out by way; voided records never. One query, however long the range. The days
     * are the store's own, as for `moneyOn` (only the date is read).
     *
     * @return list<MoneyDayDto>
     */
    public function moneyByDay(StoreId $store, DateTimeImmutable $fromDay, DateTimeImmutable $toDay, MoneyScope $scope = MoneyScope::All): array;

    /**
     * **The bank transfers still awaited** (ops.md §1.11 item 3): open orders to be paid by transfer that
     * hold less than they owe, and how much. A store that does not exist is refused
     * (`InvalidArgumentException`), as by the two reads below.
     */
    public function transfersWaiting(StoreId $store): TransfersWaitingDto;

    /**
     * **Those of them overdue, now** (ops.md §1.11 item 3; sales.md §9.5 #9): the first receipt uploaded at least
     * the store's `transferCheckHours` ago, as staff's Overdue badge says, whether or not `TransferOverdue` has been
     * fired yet. A test order never. A store that does not exist is refused (`InvalidArgumentException`).
     */
    public function transfersOverdue(StoreId $store): TransfersWaitingDto;

    /**
     * **Revenue by the store's own day** (ops.md §1.10; the owner, 2026-10-28) from `from` up to `to` (not
     * included) — moments: pass the store's midnights for whole days — each day with anything in it:
     *
     * - the orders placed that count — **a cancelled, rejected or come-back order never does**, judged by
     *   what it is now, so a past day may change — and what their customers pay for the goods after the
     *   coupon and the points, **without VAT and without shipping**; their VAT and shipping apart;
     * - **a refund on the day its return was asked**: the goods refunded by those completed, and those not
     *   finished estimated with the same arithmetic (`ReturnRefunds`) over the pieces received, or else
     *   asked, in the order they were asked — each by return and order number, never a customer;
     * - **the goods' VAT those refunds return**, counted the same way (`refundsVat`, `waitingRefundsVat`, each
     *   waiting one's `estimateVat`; ops.md §1.11, the owner, 2026-10-30), so the VAT can be shown net of
     *   refunds as revenue is. The shipping's VAT never rides along, as the shipping never does — but `vat`
     *   is the orders' VAT as charged, the shipping's included.
     *
     * @return list<RevenueDayDto> by day
     */
    public function revenueByDay(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, MoneyScope $scope = MoneyScope::All): array;

    /**
     * **Each size's sales** (ops.md §1.10, §1.11 item 4) in the orders placed from `from` up to `to` (not
     * included) that count: units, and their totals less the coupon and points shares — without VAT;
     * the gift never. Most sold first, then by size; keyset-paged, `limit` 1 to 1000, a cursor that is
     * not one starting at the top. Returns are not taken off: they come off revenue by their own day.
     */
    public function productSales(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, ?string $after = null, int $limit = 100, MoneyScope $scope = MoneyScope::All): ProductSalesPageDto;

    /**
     * **What `productSales` adds up to over the range**, to the unit, however many sizes (ops.md §4.6; the
     * owner, 2026-11-02): the same lines, summed. One query. A store that does not exist is refused
     * (`InvalidArgumentException`).
     */
    public function productSalesTotals(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, MoneyScope $scope = MoneyScope::All): ProductSalesTotalsDto;

    /**
     * **Each product's sales net of its refunds** (ops.md §1.10, the Excel "By category" sheet; the owner,
     * 2026-10-30) from `from` up to `to` (not included): every product sold in the orders placed then that
     * count, or with a piece in a return asked then — its units and goods as `productSales` counts them, and
     * the goods refunded by those returns completed (`refunds`) and estimated for those not finished
     * (`waitingRefunds`), exactly as `revenueByDay` counts them, so the products' figures add up to its. By
     * product id; keyset-paged by it, `limit` 1 to 1000, a cursor that is not one starting at the top. A
     * store that does not exist is refused (`InvalidArgumentException`).
     */
    public function productNetSales(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, ?string $after = null, int $limit = 100, MoneyScope $scope = MoneyScope::All): ProductNetSalesPageDto;

    /**
     * **Each dealership's money** (changes-2026-12.md §3.8 #1, #2; owner 2026-12-17) from `fromDay` to `toDay`, both
     * included, the store's own days (only the date is read), over the orders whose money goes to a dealership
     * (`money_to = DEALERSHIP`, so the totals are the Dealerships scope's): every dealership with such an order placed then,
     * or money paid to it or refunded through it then - and one row, `partnerId` null, for those with none assigned yet -
     * its orders that count and their totals, what it was paid (`DEALERSHIP`
     * payments) and the refunds through it, voided records never, test orders never. One dealership with
     * `partnerId`. By its English name, the unassigned last. Two queries. A store that does not exist is refused (`InvalidArgumentException`).
     *
     * @return list<DealershipMoneyDto>
     */
    public function dealershipMoney(StoreId $store, DateTimeImmutable $fromDay, DateTimeImmutable $toDay, ?string $partnerId = null): array;
}
