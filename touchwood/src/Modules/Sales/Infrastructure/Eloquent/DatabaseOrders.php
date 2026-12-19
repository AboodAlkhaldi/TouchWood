<?php

declare(strict_types=1);

namespace Modules\Sales\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use LogicException;
use Modules\Sales\Domain\Model\EditedTotals;
use Modules\Sales\Domain\Model\NewOrder;
use Modules\Sales\Domain\Model\NewOrderLine;
use Modules\Sales\Domain\Model\OrderDelivery;
use Modules\Sales\Domain\Model\OrderForEdit;
use Modules\Sales\Domain\Model\OrderLine;
use Modules\Sales\Domain\Model\OrderShipping;
use Modules\Sales\Domain\Model\OrderState;
use Modules\Sales\Domain\Model\PlacedByStaff;
use Modules\Sales\Domain\Model\PlacedOrder;
use Modules\Sales\Domain\Model\Shipment;
use Modules\Sales\Domain\Repository\Orders;
use stdClass;

/** `Orders` in SQL, no Eloquent model (sales.md §5). */
final readonly class DatabaseOrders implements Orders
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function placedFrom(string $quoteId): ?PlacedOrder
    {
        $row = $this->db->table('sales.orders')->where('quote_id', strtolower($quoteId))->first(['id', 'number']);

        return $row instanceof stdClass ? new PlacedOrder((string) $row->id, (string) $row->number) : null;
    }

    public function add(NewOrder $order): void
    {
        $this->db->table('sales.orders')->insert([
            'id' => $order->id,
            'store_id' => $order->storeId,
            'number' => $order->number,
            'quote_id' => $order->quoteId,
            'customer_id' => $order->customerId,
            'audience' => $order->audience,
            'locale' => $order->locale,
            'currency_code' => $order->currencyCode,
            'customer_name' => $order->customerName,
            'customer_email' => $order->customerEmail,
            'customer_phone' => $order->customerPhone,
            'address' => json_encode($order->address, JSON_THROW_ON_ERROR),
            'status' => 'PENDING_APPROVAL',
            'shipment_status' => 'NOT_SHIPPED',
            'way_to_pay' => $order->wayToPay,
            'coupon_id' => $order->couponId,
            'coupon_code' => $order->couponCode,
            'coupon_discount_minor' => $order->couponDiscount,
            'points_used' => $order->pointsUsed,
            'points_discount_minor' => $order->pointsDiscount,
            'gross_subtotal_minor' => $order->grossSubtotal,
            'net_subtotal_minor' => $order->netSubtotal,
            'goods_total_minor' => $order->goodsTotal,
            ...self::shippingColumns($order->shipping),
            'taxable_base_minor' => $order->taxableBase,
            'vat_minor' => $order->vat,
            'vat_rate_basis_points' => $order->vatRateBasisPoints,
            'order_total_minor' => $order->orderTotal,
            'due_minor' => $order->orderTotal,
            'paid_minor' => 0,
            'refunded_minor' => 0,
            'may_ship_unpaid' => false,
            'gift_level_id' => $order->giftLevelId,
            'wired' => $order->wired,
            'placed_at' => Moment::of($order->placedAt),
            'is_test' => $order->isTest,
            // The terms ticked (flags-2026-11.md S3.3, F16): AcceptedTerms holds the rule, both or none of each pair.
            'terms_policy_id' => $order->terms?->policyId,
            'terms_version' => $order->terms?->version,
            'terms_accepted_at' => $order->terms === null ? null : Moment::of($order->terms->acceptedAt),
            'returns_policy_id' => $order->terms?->returnsPolicyId,
            'returns_version' => $order->terms?->returnsVersion,
            // How it is delivered and who receives its money (changes-2026-12.md §3.4, §3.6).
            'delivery_mode' => $order->delivery->mode ?? OrderDelivery::CARRIERS,
            ...self::dealershipColumns($order->delivery),
            'dealership_fee_agreed' => $order->delivery->feeAgreed ?? false,
            'money_to' => $order->delivery->moneyTo ?? OrderDelivery::TO_STORE,
            // Placed by staff for the customer, the terms confirmed by them by phone (changes-2026-12.md §4.3, P27, P28).
            'placed_by' => $order->placedBy?->staffId,
            'placed_note' => $order->placedBy?->note,
            'terms_confirmed_by' => $order->terms === null ? null : $order->placedBy?->staffId,
        ]);

        $this->insertLines($order->id, $order->storeId, $order->lines);
    }

    public function replaceLines(string $orderId, string $storeId, array $lines): void
    {
        $this->db->table('sales.order_lines')->where('order_id', $orderId)->delete();
        $this->insertLines($orderId, $storeId, $lines);
    }

    /** @param  list<NewOrderLine>  $lines */
    private function insertLines(string $orderId, string $storeId, array $lines): void
    {
        $this->db->table('sales.order_lines')->insert(array_map(static fn (NewOrderLine $line): array => [
            'id' => $line->id,
            'order_id' => $orderId,
            'store_id' => $storeId,
            'product_id' => $line->productId,
            'variant_id' => $line->variantId,
            'edit_id' => $line->editId,
            'is_gift' => $line->isGift,
            'name_ar' => $line->nameAr,
            'name_en' => $line->nameEn,
            'variant_values' => json_encode($line->variantValues, JSON_THROW_ON_ERROR),
            'code' => $line->code,
            'sale_mode' => $line->saleMode,
            'price_kind' => $line->priceKind,
            'quantity' => $line->quantity,
            'unit_minor' => $line->unit,
            'list_unit_minor' => $line->listUnit,
            'total_minor' => $line->total,
            'coupon_share_minor' => $line->couponShare,
            'points_share_minor' => $line->pointsShare,
            'vat_share_minor' => $line->vatShare,
            'counts_on_stock' => $line->countsOnStock,
            'sale_unit' => $line->saleUnit,
        ], $lines));
    }

    public function lock(string $orderId): ?OrderState
    {
        $row = $this->db->table('sales.orders')->where('id', strtolower($orderId))->lockForUpdate()
            ->first(['id', 'store_id', 'number', 'customer_id', 'status', 'shipment_status', 'due_minor', 'paid_minor', 'refunded_minor', 'is_test', 'short_of_stock_at', 'currency_code', 'may_ship_unpaid', 'way_to_pay', 'goods_total_minor', 'wired', 'shipping_fee_pending', 'audience',
                'delivery_mode', 'dealership_partner_id', 'dealership_name_ar', 'dealership_name_en', 'dealership_phones', 'dealership_fee_agreed', 'money_to']);

        return $row instanceof stdClass ? new OrderState(
            (string) $row->id,
            (string) $row->store_id,
            (string) $row->number,
            (string) $row->customer_id,
            (string) $row->status,
            (string) $row->shipment_status,
            (int) $row->due_minor,
            (int) $row->paid_minor,
            (int) $row->refunded_minor,
            $row->short_of_stock_at === null ? null : CarbonImmutable::parse((string) $row->short_of_stock_at),
            (string) $row->currency_code,
            (bool) $row->may_ship_unpaid,
            (string) $row->way_to_pay,
            (int) $row->goods_total_minor,
            (bool) $row->wired,
            (bool) $row->shipping_fee_pending,
            (bool) $row->is_test,
            (string) $row->audience,
            self::deliveryOf($row),
        ) : null;
    }

    public function storeOf(string $orderId): ?string
    {
        $store = $this->db->table('sales.orders')->where('id', strtolower($orderId))->value('store_id');

        return $store === null ? null : (string) $store;
    }

    public function approve(string $orderId, string $by, DateTimeImmutable $at): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update(['status' => OrderState::APPROVED, 'decided_by' => $by, 'decided_at' => Moment::of($at)]);
    }

    public function reject(string $orderId, string $by, string $reason, DateTimeImmutable $at): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update([
            'status' => OrderState::REJECTED, 'decided_by' => $by, 'decided_at' => Moment::of($at), 'decision_reason' => $reason, 'due_minor' => 0,
        ]);
    }

    public function cancel(string $orderId, string $reason, ?string $other, ?string $by, DateTimeImmutable $at): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update([
            'status' => OrderState::CANCELLED, 'cancel_reason' => $reason, 'cancel_other' => $other, 'cancelled_by' => $by,
            'cancelled_at' => Moment::of($at), 'due_minor' => 0,
        ]);
    }

    public function flagShort(string $storeId, array $orderIds, DateTimeImmutable $at): array
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException('Orders are flagged short inside a transaction: the rows locked to flag them stay locked until it commits.');
        }

        $flagged = [];

        // In parts: PostgreSQL takes at most 65,535 bound values in one statement.
        foreach (array_chunk(array_values(array_unique(array_map('strtolower', $orderIds))), 1000) as $ids) {
            // Locked first: inside the caller's transaction nothing changes them before they are written.
            $locked = array_values(array_map('strval', $this->db->table('sales.orders')->where('store_id', $storeId)->whereIn('id', $ids)
                ->whereNull('short_of_stock_at')->whereIn('status', [OrderState::PENDING_APPROVAL, OrderState::APPROVED])->where('shipment_status', 'NOT_SHIPPED')
                ->orderBy('id')->lockForUpdate()->pluck('id')->all()));

            if ($locked !== []) {
                $this->db->table('sales.orders')->whereIn('id', $locked)->update(['short_of_stock_at' => Moment::of($at)]);
            }

            array_push($flagged, ...$locked);
        }

        sort($flagged);

        return $flagged;
    }

    public function clearShort(string $orderId): bool
    {
        return $this->db->table('sales.orders')->where('id', $orderId)->whereNotNull('short_of_stock_at')->update(['short_of_stock_at' => null]) > 0;
    }

    public function lockCustomer(string $storeId, string $customerId): void
    {
        $this->db->select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['sales:waiting:'.strtolower($storeId).':'.strtolower($customerId)], false);
    }

    public function waitingCount(string $storeId, string $customerId): int
    {
        return $this->db->table('sales.orders')->where('customer_id', strtolower($customerId))->where('store_id', strtolower($storeId))
            // A test order never fills a real customer's limit (§9.5 #14).
            ->where('status', OrderState::PENDING_APPROVAL)->where('is_test', false)->count();
    }

    public function piecesSold(string $storeId, DateTimeImmutable $since): array
    {
        return array_map('intval', $this->db->table('sales.order_lines AS l')->join('sales.orders AS o', 'o.id', '=', 'l.order_id')
            ->where('o.store_id', strtolower($storeId))->where('o.is_test', false)->where('o.placed_at', '>=', Moment::of($since))
            ->whereNotIn('o.status', [OrderState::PENDING_APPROVAL, OrderState::CANCELLED, OrderState::REJECTED, OrderState::UNDELIVERED])->where('l.is_gift', false)
            ->groupBy('l.product_id')->selectRaw('l.product_id, SUM(l.quantity) AS pieces')->pluck('pieces', 'product_id')->all());
    }

    public function storesWithUncheckedTransfers(): array
    {
        return array_values(array_map('strval', $this->db->table('sales.orders')
            ->where('way_to_pay', 'BANK_TRANSFER')->whereNull('overdue_told_at')->where('is_test', false)
            ->whereRaw('paid_minor - refunded_minor < due_minor')
            ->distinct()->pluck('store_id')->all()));
    }

    public function markTransfersOverdue(string $storeId, DateTimeImmutable $uploadedBy, DateTimeImmutable $at, int $most): array
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException('Overdue transfers are claimed inside a transaction: the rows locked to claim them stay locked until it commits.');
        }

        $ids = array_values(array_map('strval', $this->db->table('sales.orders AS o')
            ->where('o.store_id', strtolower($storeId))->where('o.way_to_pay', 'BANK_TRANSFER')->whereNull('o.overdue_told_at')->where('o.is_test', false)
            ->whereRaw('o.paid_minor - o.refunded_minor < o.due_minor')
            ->where(static fn (Builder $first) => $first->from('sales.transfer_documents AS d')->selectRaw('min(d.uploaded_at)')->whereColumn('d.order_id', 'o.id'), '<=', Moment::of($uploadedBy))
            ->orderBy('o.id')->limit($most)->lock('FOR UPDATE SKIP LOCKED')->pluck('o.id')->all()));

        if ($ids !== []) {
            $this->db->table('sales.orders')->whereIn('id', $ids)->update(['overdue_told_at' => Moment::of($at)]);
        }

        return $ids;
    }

    public function moveMoney(string $orderId, int $paid, int $refunded): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->incrementEach(['paid_minor' => $paid, 'refunded_minor' => $refunded]);
    }

    public function lowerDue(string $orderId, int $refund): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->decrement('due_minor', $refund);
    }

    public function allowShipUnpaid(string $orderId, bool $allow): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update(['may_ship_unpaid' => $allow]);
    }

    public function transferDocuments(string $orderId): array
    {
        return array_values(array_map('strval', $this->db->table('sales.transfer_documents')->where('order_id', $orderId)->orderBy('position')->pluck('media_id')->all()));
    }

    public function addTransferDocument(string $orderId, string $storeId, string $mediaId, int $position, DateTimeImmutable $at): void
    {
        $this->db->table('sales.transfer_documents')->insert(['order_id' => $orderId, 'store_id' => $storeId, 'media_id' => $mediaId, 'position' => $position, 'uploaded_at' => Moment::of($at)]);
    }

    public function pieces(string $orderId): array
    {
        $rows = $this->db->table('sales.order_lines')->where('order_id', $orderId)
            ->groupBy('variant_id', 'is_gift')->orderBy('variant_id')->orderBy('is_gift')
            ->selectRaw('variant_id, is_gift, SUM(quantity) AS quantity')->get();

        return array_values(array_map(static fn (stdClass $row): array => [
            'variantId' => (string) $row->variant_id, 'quantity' => (int) $row->quantity, 'gift' => (bool) $row->is_gift,
        ], $rows->all()));
    }

    public function ship(string $orderId, Shipment $shipment, DateTimeImmutable $at): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update([
            'shipment_status' => OrderState::SHIPPED, 'shipped_at' => Moment::of($at), ...self::shipmentColumns($shipment),
        ]);
    }

    public function deliver(string $orderId, DateTimeImmutable $at, DateTimeImmutable $returnDeadline): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update([
            'status' => OrderState::COMPLETED, 'shipment_status' => 'DELIVERED', 'delivered_at' => Moment::of($at), 'return_deadline_at' => Moment::of($returnDeadline),
        ]);
    }

    public function cameBack(string $orderId, string $cameBackId, DateTimeImmutable $at): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update([
            'status' => OrderState::UNDELIVERED, 'shipment_status' => 'CAME_BACK', 'came_back_at' => Moment::of($at), 'came_back_id' => $cameBackId, 'due_minor' => 0,
        ]);
    }

    public function countingOnStock(string $orderId): array
    {
        return array_values(array_map('strval', $this->db->table('sales.order_lines')->where('order_id', $orderId)->where('counts_on_stock', true)
            ->distinct()->orderBy('variant_id')->pluck('variant_id')->all()));
    }

    public function ticked(string $orderId): array
    {
        return array_values(array_map('strval', $this->db->table('sales.order_ticks')->where('order_id', $orderId)->orderBy('variant_id')->pluck('variant_id')->all()));
    }

    public function tick(string $orderId, string $storeId, array $variantIds, string $by, DateTimeImmutable $at): void
    {
        $this->db->table('sales.order_ticks')->insertOrIgnore(array_map(static fn (string $variantId): array => [
            'order_id' => $orderId, 'store_id' => $storeId, 'variant_id' => $variantId, 'ticked_by' => $by, 'ticked_at' => Moment::of($at),
        ], $variantIds));
    }

    public function forEdit(string $orderId): ?OrderForEdit
    {
        $row = $this->db->table('sales.orders')->where('id', strtolower($orderId))->first();

        if (! $row instanceof stdClass) {
            return null;
        }

        // A size's parts oldest first: those placed with the order, then each edit's in turn.
        $lines = $this->db->table('sales.order_lines AS l')->leftJoin('sales.order_edits AS e', 'e.id', '=', 'l.edit_id')
            ->where('l.order_id', $row->id)->orderByRaw('l.edit_id IS NOT NULL, e.at, l.edit_id, l.id')->get(['l.*']);

        /** @var array<string, mixed> $address */
        $address = json_decode((string) $row->address, true, 512, JSON_THROW_ON_ERROR);

        return new OrderForEdit(
            (string) $row->id, (string) $row->store_id, (string) $row->customer_id, (string) $row->audience, (string) $row->currency_code,
            (int) $row->vat_rate_basis_points, self::shippingOf($row),
            $row->coupon_id === null ? null : (string) $row->coupon_id, (int) $row->coupon_discount_minor, (int) $row->points_used, (int) $row->points_discount_minor,
            $row->gift_level_id === null ? null : (string) $row->gift_level_id, (int) $row->order_total_minor, (int) $row->paid_minor, (int) $row->refunded_minor,
            $address, (bool) $row->wired,
            array_values(array_map(static function (stdClass $line): OrderLine {
                /** @var list<array{attributeAr: string, attributeEn: string, valueAr: string, valueEn: string}> $values */
                $values = json_decode((string) $line->variant_values, true, 512, JSON_THROW_ON_ERROR);

                return new OrderLine(
                    (string) $line->id, (string) $line->product_id, (string) $line->variant_id, $line->edit_id === null ? null : (string) $line->edit_id,
                    (bool) $line->is_gift, (string) $line->name_ar, (string) $line->name_en, $values, (string) $line->code, (string) $line->sale_mode,
                    $line->price_kind === null ? null : (string) $line->price_kind, (int) $line->quantity, (int) $line->unit_minor, (int) $line->list_unit_minor,
                    (int) $line->total_minor, (int) $line->coupon_share_minor, (bool) $line->counts_on_stock, (string) $line->sale_unit,
                );
            }, $lines->all())),
            $row->delivery_mode === OrderDelivery::DEALERSHIPS,
            $row->dealership_partner_id === null ? null : (string) $row->dealership_partner_id,
            (bool) $row->dealership_fee_agreed,
        );
    }

    public function addEdit(string $editId, string $orderId, string $storeId, string $reason, string $by, DateTimeImmutable $at, array $before, array $after): void
    {
        $this->db->table('sales.order_edits')->insert([
            'id' => $editId, 'order_id' => $orderId, 'store_id' => $storeId, 'reason' => $reason, 'by' => $by, 'at' => Moment::of($at),
            'before' => json_encode($before, JSON_THROW_ON_ERROR), 'after' => json_encode($after, JSON_THROW_ON_ERROR),
        ]);
    }

    public function changeTotals(string $orderId, EditedTotals $totals): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update([
            'coupon_discount_minor' => $totals->couponDiscount,
            'points_used' => $totals->pointsUsed,
            'points_discount_minor' => $totals->pointsDiscount,
            'gross_subtotal_minor' => $totals->grossSubtotal,
            'net_subtotal_minor' => $totals->netSubtotal,
            'goods_total_minor' => $totals->goodsTotal,
            ...self::shippingColumns($totals->shipping),
            'taxable_base_minor' => $totals->taxableBase,
            'vat_minor' => $totals->vat,
            'order_total_minor' => $totals->orderTotal,
            'due_minor' => $totals->orderTotal,
            'gift_level_id' => $totals->giftLevelId,
            ...($totals->address === null ? [] : ['address' => json_encode($totals->address, JSON_THROW_ON_ERROR)]),
        ]);
    }

    public function setShippingFee(string $orderId, OrderShipping $shipping, int $orderTotal): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update([...self::shippingColumns($shipping), 'order_total_minor' => $orderTotal, 'due_minor' => $orderTotal]);
    }

    public function forgetPlacedNotes(string $customerId): void
    {
        $this->db->table('sales.orders')->where('customer_id', $customerId)->whereNotNull('placed_note')
            ->where('placed_note', '<>', PlacedByStaff::NOTE_FORGOTTEN)->update(['placed_note' => PlacedByStaff::NOTE_FORGOTTEN]);
    }

    public function forgetEmail(string $customerId): void
    {
        $this->db->table('sales.orders')->where('customer_id', $customerId)->whereNotNull('customer_email')->update(['customer_email' => null]);
    }

    public function recordHistory(string $orderId, string $storeId, string $kind, ?string $editId, ?string $by, DateTimeImmutable $at, array $detail): void
    {
        $this->db->table('sales.order_history')->insert([
            'order_id' => $orderId,
            'store_id' => $storeId,
            'kind' => $kind,
            'edit_id' => $editId,
            'by' => $by,
            'at' => Moment::of($at),
            'detail' => json_encode($detail === [] ? (object) [] : $detail, JSON_THROW_ON_ERROR),
        ]);
    }

    public function shipment(string $orderId): ?Shipment
    {
        $row = $this->db->table('sales.orders')->where('id', $orderId)->first(['carrier_id', 'carrier_ar', 'carrier_en', 'tracking_number', 'tracking_link']);

        if (! $row instanceof stdClass || $row->carrier_en === null) {
            return null;
        }

        $text = static fn (mixed $value): ?string => $value === null ? null : (string) $value;

        return new Shipment($text($row->carrier_id), (string) $row->carrier_ar, (string) $row->carrier_en, $text($row->tracking_number), $text($row->tracking_link));
    }

    public function correctShipment(string $orderId, Shipment $shipment): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update(self::shipmentColumns($shipment));
    }

    public function assignDealership(string $orderId, OrderDelivery $dealership): void
    {
        $this->db->table('sales.orders')->where('id', $orderId)->update(self::dealershipColumns($dealership));
    }

    /** @return array<string, mixed> the dealership's columns: none for an order with no dealership */
    private static function dealershipColumns(?OrderDelivery $delivery): array
    {
        $partner = $delivery?->partnerId;

        return [
            'dealership_partner_id' => $partner,
            'dealership_name_ar' => $partner === null ? null : $delivery->nameAr,
            'dealership_name_en' => $partner === null ? null : $delivery->nameEn,
            'dealership_phones' => $partner === null ? null : json_encode($delivery->phones, JSON_THROW_ON_ERROR),
        ];
    }

    private static function deliveryOf(stdClass $row): OrderDelivery
    {
        $text = static fn (mixed $value): ?string => $value === null ? null : (string) $value;
        /** @var list<string> $phones */
        $phones = $row->dealership_phones === null ? [] : json_decode((string) $row->dealership_phones, true, 512, JSON_THROW_ON_ERROR);

        return new OrderDelivery(
            (string) $row->delivery_mode, $text($row->dealership_partner_id), $text($row->dealership_name_ar), $text($row->dealership_name_en),
            $phones, (bool) $row->dealership_fee_agreed, (string) $row->money_to,
        );
    }

    /** @return array<string, mixed> the columns of an order's shipping */
    private static function shippingColumns(OrderShipping $shipping): array
    {
        return [
            'shipping_fee_minor' => $shipping->fee,
            'shipping_rule_fee_minor' => $shipping->ruleFee,
            'shipping_rule_free_above_minor' => $shipping->ruleFreeAbove,
            'shipping_free_kind' => $shipping->ruleFreeKind,
            'shipping_fee_pending' => $shipping->pending,
            'ordered_carrier_id' => $shipping->carrierId,
            'ordered_carrier_ar' => $shipping->carrierAr,
            'ordered_carrier_en' => $shipping->carrierEn,
        ];
    }

    private static function shippingOf(stdClass $row): OrderShipping
    {
        $text = static fn (mixed $value): ?string => $value === null ? null : (string) $value;

        return new OrderShipping(
            (int) $row->shipping_fee_minor, (int) $row->shipping_rule_fee_minor,
            $row->shipping_rule_free_above_minor === null ? null : (int) $row->shipping_rule_free_above_minor, $text($row->shipping_free_kind),
            (bool) $row->shipping_fee_pending, $text($row->ordered_carrier_id), $text($row->ordered_carrier_ar), $text($row->ordered_carrier_en),
        );
    }

    /** @return array<string, mixed> the columns of an order's shipment */
    private static function shipmentColumns(Shipment $shipment): array
    {
        return [
            'carrier_id' => $shipment->carrierId, 'carrier_ar' => $shipment->carrierAr, 'carrier_en' => $shipment->carrierEn,
            'tracking_number' => $shipment->trackingNumber, 'tracking_link' => $shipment->trackingLink,
        ];
    }
}
