<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Listener;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Ops\Application\Alerts\DealershipMessages;
use Modules\Ops\Application\Alerts\EventMessage;
use Modules\Ops\Infrastructure\Eloquent\HandledEvents;
use Modules\Ops\Public\Enums\MessageKind;
use Modules\Sales\Public\Contracts\SalesReports;
use Modules\Sales\Public\Events\DealershipAssigned;
use Modules\Sales\Public\Events\OrderCancelled;
use Modules\Sales\Public\Events\OrderEdited;
use Modules\Sales\Public\Events\OrderPlaced;
use Modules\Sales\Public\Events\OrderRejected;

/**
 * Tells the dealership of an order what happened to it (ops.md §1.12; changes-2026-12.md §3.5, owner 2026-12-17):
 *
 * - placed with a dealership: the new order, the go-ahead (D1; R2-8 (b), R3-5 (b)) - before staff approve it;
 * - a dealership assigned to an order placed "to be arranged", approved or not: the new order to it (D1);
 * - the dealership changed before the hand-over: "Cancelled, do not deliver" to the one before (D2), the new order to the
 *   new one (D1);
 * - rejected or cancelled: "Cancelled, do not deliver" to its dealership (D2; Q21 (a));
 * - edited by staff: its new lines and total (D3).
 *
 * An order by carriers, or with no dealership yet, tells no one. The dealership is the order's when the listener runs, or
 * the ones `DealershipAssigned` names. From the queue, retried on failure; once per event (`ops.handled_events`), so an
 * event the outbox delivers again sends nothing twice.
 */
final class TellDealershipAboutOrder implements ShouldQueue
{
    /** Five attempts over about 36 minutes: the database away. */
    public int $tries = 5;

    /** @var list<int> seconds before each retry */
    public array $backoff = [10, 60, 300, 1800];

    public function __construct(
        private readonly DealershipMessages $dealerships,
        private readonly SalesReports $sales,
        private readonly HandledEvents $handled,
    ) {}

    public function handle(OrderPlaced|OrderRejected|OrderCancelled|OrderEdited|DealershipAssigned $event): void
    {
        $store = strtolower($event->storeId);
        $orderId = strtolower($event->orderId);
        // The event's id rides along: a failed send alerts staff once per message (DealershipEmailFailures).
        $message = static fn (MessageKind $kind, string $partnerId): EventMessage => new EventMessage($kind, $store, [
            'orderId' => $orderId, 'partnerId' => strtolower($partnerId), 'eventId' => strtolower($event->eventId),
        ]);

        $this->handled->once($event->eventId, self::class, function () use ($event, $orderId, $message): void {
            if ($event instanceof DealershipAssigned) {
                if ($event->previousPartnerId !== null) {
                    $this->dealerships->tell($message(MessageKind::DealershipCancelled, $event->previousPartnerId));
                }

                $this->dealerships->tell($message(MessageKind::DealershipNewOrder, $event->partnerId));

                return;
            }

            $partnerId = $this->sales->orderForMessage($orderId, 'en')?->dealershipPartnerId;

            if ($partnerId === null) {
                return;
            }

            $this->dealerships->tell($message(match (true) {
                $event instanceof OrderPlaced => MessageKind::DealershipNewOrder,
                $event instanceof OrderEdited => MessageKind::DealershipChanged,
                default => MessageKind::DealershipCancelled,
            }, $partnerId));
        });
    }
}
