<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Command\SetStaffContactOnly;

use Modules\Shipping\Application\Dealership\DealershipChange;
use Modules\Shipping\Application\ShippingAudit;
use Modules\Shipping\Application\ShippingPermissions;
use Modules\Shipping\Domain\Exception\InvalidShippingInput;
use Modules\Shipping\Domain\Repository\DealershipRepository;
use Shared\Application\Unauthorized;

/**
 * "Dealership orders: staff contact only" (changes-2026-12.md §3.6): a Super Admin's only (R3-2 (a)). On, the customer of
 * a dealerships store pays the dealership through Staff contact; off, the store's ways to pay apply and the customer pays
 * us. Read by Sales when an order is placed (`money_to`, P13); changing it never moves an order already placed.
 */
final readonly class SetStaffContactOnlyHandler
{
    public const string PERMISSION = ShippingPermissions::MODE_MANAGE;

    public function __construct(
        private DealershipChange $change,
        private DealershipRepository $dealerships,
    ) {}

    /**
     * @throws InvalidShippingInput|Unauthorized
     */
    public function handle(SetStaffContactOnly $command): void
    {
        $store = $this->change->authorize(self::PERMISSION, $command->storeId);

        $this->change->run($store->id, function () use ($store, $command): array {
            $was = $this->dealerships->mode($store->id);

            if ($was['staffContactOnly'] === $command->on) {
                return [null, []];
            }

            $this->dealerships->saveMode($store->id, $was['mode'], $command->on, $this->change->staffId());

            return [null, [ShippingAudit::entry('delivery', 'staff_contact_changed', $store->id, $store->id, ['staff_contact_only' => $was['staffContactOnly'] ? 'true' : 'false'], ['staff_contact_only' => $command->on ? 'true' : 'false'])]];
        });
    }
}
