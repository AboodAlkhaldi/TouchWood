<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Messages;

use Illuminate\Support\Str;
use Modules\Access\Public\Enums\StaffNotificationTopic;
use Modules\Ops\Application\Alerts\DealershipEmailAlarm;
use Modules\Ops\Application\Alerts\EventMessage;
use Modules\Ops\Application\Alerts\StaffAlerts;
use Modules\Ops\Infrastructure\Eloquent\HandledEvents;
use Modules\Ops\Public\Enums\MessageKind;
use Throwable;

/**
 * S11, "Dealership email failed" (ops.md §1.6; changes-2026-12.md §3.5 #5, pick P12): a dealership's email (D1-D3) could not
 * be sent or made, so the staff of the order's store who hold `sales.order.fulfil` - those who follow a dealership order
 * (P30) - are told, by the Dealership Emails topic's switches, with the order's number, the dealership and the order's page,
 * to send it the order's PDF by hand.
 *
 * **Once per dealership message**: a claim in `ops.handled_events` keyed on the event that made it and its kind, so a message
 * to three addresses that all fail, or one alerted at Brevo's refusal and again when the queue gives up, alerts once. A
 * message that names no event is claimed on the caller's fallback key (a sent message's id) instead: never silenced. Never
 * in the sender's way: whatever breaks here is reported, and the provider's failure is still the one the job meets.
 */
final readonly class DealershipEmailFailures implements DealershipEmailAlarm
{
    public const string PERMISSION = 'sales.order.fulfil';

    public const string LISTENER = 'dealership_email_failed';

    public function __construct(
        private HandledEvents $handled,
        private StaffAlerts $alerts,
    ) {}

    public function alert(EventMessage $message, string $fallbackKey): void
    {
        if (! $message->kind->isForDealership()) {
            return;
        }

        $eventId = $message->string('eventId');
        $key = Str::isUuid($eventId) ? 'event:'.strtolower($eventId).':'.$message->kind->value : 'fallback:'.$fallbackKey;
        $alert = new EventMessage(MessageKind::DealershipEmailFailed, $message->storeId, [
            'orderId' => $message->string('orderId'),
            'partnerId' => $message->string('partnerId'),
        ]);

        try {
            $this->handled->once(HandledEvents::keyOf($key), self::LISTENER, fn () => $this->alerts->alert($alert, StaffNotificationTopic::DealershipEmails, self::PERMISSION));
        } catch (Throwable $broken) {
            report($broken);
        }
    }
}
