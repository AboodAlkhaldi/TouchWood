<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Command\AssignDealership;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Modules\Platform\Public\Dto\AuditChanges;
use Modules\Sales\Application\Order\OrderAccess;
use Modules\Sales\Application\Order\OrderUndoing;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\DealershipHasMoney;
use Modules\Sales\Domain\Exception\InvalidOrderChange;
use Modules\Sales\Domain\Exception\InvalidSalesAttribute;
use Modules\Sales\Domain\Exception\OrderNotFound;
use Modules\Sales\Domain\Model\OrderDelivery;
use Modules\Sales\Domain\Model\OrderState;
use Modules\Sales\Domain\Repository\MoneyRecords;
use Modules\Sales\Domain\Repository\Orders;
use Modules\Sales\Public\Events\DealershipAssigned;
use Modules\Shipping\Public\Contracts\ShippingApi;
use Shared\Application\Unauthorized;
use Shared\Infrastructure\Outbox\Outbox;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * Staff assign the dealership of a dealership order, or change it (changes-2026-12.md §3.4 #4, §3.7; pick P30): by staff
 * holding `sales.order.fulfil` in the order's store **One of the store's switched-on dealerships**
 * (Shipping's), its names and phones snapshotted as they are now; **only until it is handed over**, on an order waiting or
 * approved. Its money stays where placing put it (P25), and its fee as it is: an order placed "to be arranged" keeps its
 * fee to be set by staff (Set Shipping Fee). The same dealership again changes nothing. Under the order's lock; in the
 * history and audited (`sales.order.dealership_assigned`, the partner before and after), and published as
 * `DealershipAssigned` with both partners, so Ops tells the new dealership and the one before (§3.5 #1; ops.md §1.12).
 */
final readonly class AssignDealershipHandler
{
    public const string PERMISSION = SalesPermissions::ORDER_FULFIL;

    public function __construct(
        private OrderAccess $access,
        private Orders $orders,
        private OrderUndoing $changes,
        private ShippingApi $shipping,
        private ConnectionInterface $db,
        private Outbox $outbox,
        private MoneyRecords $money,
    ) {}

    /**
     * @throws Unauthorized|InvalidSalesAttribute|OrderNotFound|InvalidOrderChange|DealershipHasMoney
     */
    public function handle(AssignDealership $command): void
    {
        [$orderId, $storeId, $staffId] = $this->access->authorize(self::PERMISSION, $command->orderId);
        $partnerId = strtolower(trim($command->partnerId));
        // Read before the lock: Shipping's and Content's rows, never locked here.
        $dealership = Ulids::valid($partnerId) ? $this->shipping->dealership($storeId, $partnerId) : null;

        if ($dealership === null || ! $dealership->active || $dealership->storeId !== $storeId->value) {
            throw new InvalidSalesAttribute('dealership', 'one of the store\'s switched-on dealerships');
        }

        $this->db->transaction(function () use ($orderId, $staffId, $dealership): void {
            $order = $this->orders->lock($orderId) ?? throw new OrderNotFound;
            $before = $order->delivery?->partnerId;

            if (! $order->byDealership() || $order->shipmentStatus !== OrderState::NOT_SHIPPED
                || ! in_array($order->status, [OrderState::PENDING_APPROVAL, OrderState::APPROVED], true)) {
                throw new InvalidOrderChange;
            }

            if ($before === $dealership->partnerId) {
                return;
            }

            // Money marked paid to the dealership, or refunded through it, stays its: voided first (changes-2026-12.md §3.6).
            if ($before !== null && $this->money->hasDealershipMoney($order->id)) {
                throw new DealershipHasMoney;
            }

            $this->orders->assignDealership($order->id, new OrderDelivery(
                OrderDelivery::DEALERSHIPS, $dealership->partnerId, $dealership->nameAr, $dealership->nameEn, $dealership->phones,
            ));
            $this->outbox->record(new DealershipAssigned((string) Str::uuid(), $order->id, $order->storeId, $order->customerId, $dealership->partnerId, $before, CarbonImmutable::now()));
            // The fee's mode before and after - unchanged by an assignment, written so the history says so.
            $fee = $order->shippingFeePending ? 'TO_BE_SET' : (($order->delivery->feeAgreed ?? false) ? 'AGREED' : 'SET');
            $this->changes->record($order, 'DEALERSHIP_ASSIGNED', $staffId, CarbonImmutable::now(), AuditChanges::none()
                ->changed('dealership_partner_id', $before, $dealership->partnerId), ['partnerId' => $dealership->partnerId, 'before' => $before, 'feeBefore' => $fee, 'feeAfter' => $fee]);
        }, 3);
    }
}
