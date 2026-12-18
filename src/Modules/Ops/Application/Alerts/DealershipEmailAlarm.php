<?php

declare(strict_types=1);

namespace Modules\Ops\Application\Alerts;

/**
 * S11, "Dealership email failed" (ops.md §1.6; changes-2026-12.md §3.5 #5, P12): a dealership's email (D1-D3) could not be
 * sent, or could not even be made, so the store's `sales.order.fulfil` holders send the order's PDF by hand. Infrastructure
 * keeps it to once per dealership message.
 */
interface DealershipEmailAlarm
{
    /**
     * @param  EventMessage  $message  the dealership's message that failed
     * @param  string  $fallbackKey  what makes it once when the message names no event (a sent message's id, say)
     */
    public function alert(EventMessage $message, string $fallbackKey): void;
}
