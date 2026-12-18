<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Command\HandToDealership;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Modules\Inventory\Public\Contracts\InventoryApi;
use Modules\Inventory\Public\Dto\HoldLineDto;
use Modules\Platform\Public\Dto\AuditChanges;
use Modules\Sales\Application\Order\OrderAccess;
use Modules\Sales\Application\Order\OrderUndoing;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\InvalidOrderChange;
use Modules\Sales\Domain\Exception\NoDealership;
use Modules\Sales\Domain\Exception\NotShippable;
use Modules\Sales\Domain\Exception\OrderNotFound;
use Modules\Sales\Domain\Exception\ShippingFeeNotSet;
use Modules\Sales\Domain\Exception\TestOrderNotShippable;
use Modules\Sales\Domain\Model\OrderDelivery;
use Modules\Sales\Domain\Model\OrderState;
use Modules\Sales\Domain\Model\Shipment;
use Modules\Sales\Domain\Repository\Orders;
use Modules\Sales\Public\Events\OrderShipped;
use Shared\Application\Unauthorized;
use Shared\Infrastructure\Outbox\Outbox;

/**
 * **"Handed to the dealership"** (changes-2026-12.md §3.7; picks P14, P25, P30): what Ship is for a carrier order, for a
 * dealership order - its one shipment, with **no carrier and no tracking**, the dealership's names recorded as it was
 * handed. Then Delivered or Came back as any shipped order. By staff holding `sales.order.fulfil` in its store.
 *
 * Refused (`InvalidOrderChange`) for a carrier order or one handed already; (`NoDealership`) while no dealership is
 * assigned; (`ShippingFeeNotSet`) while its fee is to be set; (`NotShippable`) while not approved, or - **for an order
 * whose money goes to the store** - while what it holds is less than is due without "may ship unpaid", as Ship. **An order
 * whose money goes to the dealership is handed over unpaid** (R4-1 (a)): the dealership often collects on delivery; the
 * rule follows the order's own `money_to`, never the switch as it is now. `OrderShipped` told; Inventory's `ship` last,
 * once, as Ship. Audited: the dealership as written only, as a carrier is.
 */
final readonly class HandToDealershipHandler
{
    public const string PERMISSION = SalesPermissions::ORDER_FULFIL;

    public function __construct(
        private OrderAccess $access,
        private Orders $orders,
        private OrderUndoing $changes,
        private InventoryApi $inventory,
        private ConnectionInterface $db,
        private Outbox $outbox,
    ) {}

    /**
     * @throws Unauthorized|OrderNotFound|InvalidOrderChange|NoDealership|ShippingFeeNotSet|NotShippable|TestOrderNotShippable
     */
    public function handle(HandToDealership $command): void
    {
        [$orderId, , $staffId] = $this->access->authorize(self::PERMISSION, $command->orderId);

        $this->db->transaction(function () use ($orderId, $staffId): void {
            $order = $this->orders->lock($orderId) ?? throw new OrderNotFound;
            $delivery = $order->delivery;

            if ($order->isTest) {
                throw new TestOrderNotShippable;
            }

            if ($delivery === null || ! $delivery->byDealership() || $order->shipmentStatus !== OrderState::NOT_SHIPPED) {
                throw new InvalidOrderChange;
            }

            if ($delivery->partnerId === null || $delivery->nameAr === null || $delivery->nameEn === null) {
                throw new NoDealership;
            }

            if ($order->shippingFeePending) {
                throw new ShippingFeeNotSet;
            }

            $unpaidAllowed = $delivery->moneyTo === OrderDelivery::TO_DEALERSHIP || $order->mayShipUnpaid;

            if (! $order->isApproved() || ($order->held() < $order->due && ! $unpaidAllowed)) {
                throw new NotShippable;
            }

            $now = CarbonImmutable::now();
            $this->orders->ship($order->id, new Shipment(null, $delivery->nameAr, $delivery->nameEn, null, null), $now);
            $this->outbox->record(new OrderShipped((string) Str::uuid(), $order->id, $order->storeId, $order->customerId, $now));
            $this->changes->record($order, 'HANDED_TO_DEALERSHIP', $staffId, $now, AuditChanges::none()
                ->changed('shipment_status', $order->shipmentStatus, OrderState::SHIPPED)->changed('dealership_partner_id', null, $delivery->partnerId), ['partnerId' => $delivery->partnerId]);

            // Last, once: the stock taken off.
            $this->inventory->ship($order->id, array_map(
                static fn (array $piece): HoldLineDto => new HoldLineDto($piece['variantId'], $piece['quantity'], $piece['gift']),
                $this->orders->pieces($order->id),
            ));
        }, 3);
    }
}
