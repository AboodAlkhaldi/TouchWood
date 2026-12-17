<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Listener;

use Modules\Content\Public\Events\PartnerLeftDealerships;
use Modules\Shipping\Application\Dealership\DealershipChange;
use Modules\Shipping\Application\ShippingAudit;
use Modules\Shipping\Domain\Repository\DealershipRepository;
use Shared\Infrastructure\Outbox\ProcessedEvents;

/**
 * A partner is no dealership any more - deleted, or saved as a Partner (changes-2026-12.md §3.3; shipping.md §1.8): its
 * order side goes, its fee groups and areas with it, so another dealership of the store may serve those areas. Under the
 * store's dealerships' lock, audited `shipping.dealership.removed`; once per event (the outbox delivers at least once).
 */
final readonly class DropDealershipOrderSide
{
    public function __construct(
        private DealershipChange $change,
        private DealershipRepository $dealerships,
        private ProcessedEvents $processed,
    ) {}

    public function handle(PartnerLeftDealerships $event): void
    {
        $storeId = strtolower($event->storeId);
        $partnerId = strtolower($event->partnerId);

        $this->processed->once($event->eventId, self::class, function () use ($storeId, $partnerId): void {
            $this->change->run($storeId, function () use ($storeId, $partnerId): array {
                $was = $this->dealerships->remove($storeId, $partnerId);

                return [null, $was === null ? [] : [ShippingAudit::entry('dealership', 'removed', $partnerId, $storeId, $was->snapshot(), [])]];
            });
        });
    }
}
