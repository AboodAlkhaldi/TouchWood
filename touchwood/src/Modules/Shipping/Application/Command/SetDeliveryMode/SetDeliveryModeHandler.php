<?php

declare(strict_types=1);

namespace Modules\Shipping\Application\Command\SetDeliveryMode;

use Modules\Shipping\Application\Dealership\DealershipChange;
use Modules\Shipping\Application\ShippingAudit;
use Modules\Shipping\Application\ShippingPermissions;
use Modules\Shipping\Domain\Exception\InvalidShippingInput;
use Modules\Shipping\Domain\Repository\DealershipRepository;
use Modules\Shipping\Public\Enums\DeliveryMode;
use Shared\Application\Unauthorized;

/**
 * Carriers ↔ Dealerships for a store (changes-2026-12.md §3.2 #1): a Super Admin's only (Q28 (a)). Turning dealerships on
 * turns "Dealership orders: staff contact only" On with it (R3-3 (a)); going back to carriers leaves the switch as it is.
 * Orders already placed keep how they were delivered (§3.2 #4); the carriers keep their data, unused.
 */
final readonly class SetDeliveryModeHandler
{
    public const string PERMISSION = ShippingPermissions::MODE_MANAGE;

    public function __construct(
        private DealershipChange $change,
        private DealershipRepository $dealerships,
    ) {}

    /**
     * @throws InvalidShippingInput|Unauthorized
     */
    public function handle(SetDeliveryMode $command): void
    {
        $store = $this->change->authorize(self::PERMISSION, $command->storeId);
        $mode = DeliveryMode::tryFrom(strtoupper(trim($command->mode))) ?? throw new InvalidShippingInput('mode', 'CARRIERS or DEALERSHIPS');

        $this->change->run($store->id, function () use ($store, $mode): array {
            $was = $this->dealerships->mode($store->id);

            if ($was['mode'] === $mode) {
                return [null, []];
            }

            $staffContactOnly = $mode === DeliveryMode::Dealerships ? true : $was['staffContactOnly'];
            $this->dealerships->saveMode($store->id, $mode, $staffContactOnly, $this->change->staffId());

            return [null, [ShippingAudit::entry(
                'delivery',
                'mode_changed',
                $store->id,
                $store->id,
                ['mode' => $was['mode']->value, 'staff_contact_only' => $was['staffContactOnly'] ? 'true' : 'false'],
                ['mode' => $mode->value, 'staff_contact_only' => $staffContactOnly ? 'true' : 'false'],
            )]];
        });
    }
}
