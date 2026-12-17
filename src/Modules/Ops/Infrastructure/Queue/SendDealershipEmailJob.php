<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Queue;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Ops\Application\Alerts\DealershipEmailAlarm;
use Modules\Ops\Application\Alerts\EventMessage;
use Modules\Ops\Application\Alerts\EventSender;
use Modules\Ops\Application\Messages\FailureKind;
use Modules\Ops\Application\Messages\ProviderFailed;

/**
 * One email to a dealership (ops.md §1.12: D1-D3) at one of its order emails, its `ops.sent_messages` row already written
 * QUEUED with the dealership and the address. It carries ids, the address and the source event's id; the words and the PDF
 * are made when it runs. Sent as an event's email is (SendEventEmailJob): retried by the provider's failure rules, then
 * FAILED after the last attempt; at least once.
 *
 * **A failure tells the store's staff (S11; changes-2026-12.md §3.5 #5, P12)**, so they send the order's PDF by hand: at
 * once when the email cannot be made (its PDF or order unreadable, the dealership gone for a "do not deliver") or Brevo
 * refuses it in a way the queue's tries do not mend soon (the address, the setup, a key or the credit), else when the queue
 * gives up. Once per dealership message, whatever the number of its addresses (DealershipEmailAlarm); a message naming no
 * event falls back to its sent message's id.
 */
final class SendDealershipEmailJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** No limit on tries, which the waits of ProviderFailureRules would use up: failures are what count. */
    public int $tries = 0;

    /** Five failures over about 36 minutes: Brevo away. */
    public int $maxExceptions = 5;

    /** @var list<int> seconds before each retry */
    public array $backoff = [10, 60, 300, 1800];

    public function __construct(
        public EventMessage $message,
        public string $partnerId,
        public string $address,
        public string $sentId,
    ) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new ProviderFailureRules];
    }

    public function handle(EventSender $sender, DealershipEmailAlarm $alarm): void
    {
        try {
            if (! $sender->emailDealership($this->message, $this->partnerId, $this->address, $this->sentId)) {
                $alarm->alert($this->message, 'sent:'.$this->sentId);
            }
        } catch (ProviderFailed $failed) {
            if (in_array($failed->kind, [FailureKind::OneAddress, FailureKind::NotSetUp, FailureKind::WaitsForPerson], true)) {
                $alarm->alert($this->message, 'sent:'.$this->sentId);
            }

            throw $failed;
        }
    }

    public function failed(): void
    {
        app(EventSender::class)->failed($this->sentId);
        app(DealershipEmailAlarm::class)->alert($this->message, 'sent:'.$this->sentId);
    }
}
