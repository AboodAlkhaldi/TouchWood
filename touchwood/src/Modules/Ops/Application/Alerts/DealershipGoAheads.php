<?php

declare(strict_types=1);

namespace Modules\Ops\Application\Alerts;

/**
 * The new order's email (D1, the go-ahead; ops.md §1.12) goes **once per order and dealership** while it stands: a change of
 * dealership in the moment between placing and its listener would otherwise tell the new one twice. "Cancelled, do not
 * deliver" (D2) to that dealership releases it, so an order given back to a dealership it was taken from tells it again.
 * Claimed and released in the listener's transaction.
 */
interface DealershipGoAheads
{
    /** Whether the go-ahead to this dealership is to be sent now: false while one stands for the order. */
    public function claim(string $orderId, string $partnerId): bool;

    public function release(string $orderId, string $partnerId): void;
}
