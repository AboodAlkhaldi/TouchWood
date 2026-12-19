<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * Every Ops listener runs once per event (ops.md §5, §6: `ops.handled_events`), as Shared's
 * ProcessedEvents does for the outbox's critical listeners: the event's id and the listener's name are
 * written in the same transaction as the work, under their key. A second arrival finds them and does
 * nothing; two at once wait for each other, and the second finds them too.
 */
final readonly class HandledEvents
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    /**
     * A key for work that no event names (a dealership's go-ahead, an alert's claim): a name-based UUID (version 5's layout,
     * SHA-1 of the name), the same for the same name.
     */
    public static function keyOf(string $name): string
    {
        $hash = sha1('ops:'.$name);

        return sprintf('%s-%s-5%s-%x%s-%s', substr($hash, 0, 8), substr($hash, 8, 4), substr($hash, 13, 3),
            (hexdec($hash[16]) & 0x3) | 0x8, substr($hash, 17, 3), substr($hash, 20, 12));
    }

    /**
     * Runs the work once for this event and listener; true when it ran now.
     *
     * @param  Closure(): void  $work
     */
    public function once(string $eventId, string $listener, Closure $work): bool
    {
        return $this->db->transaction(function () use ($eventId, $listener, $work): bool {
            $taken = $this->db->table('ops.handled_events')->insertOrIgnore([
                'event_id' => strtolower($eventId),
                'listener' => $listener,
                'handled_at' => Moment::of(CarbonImmutable::now()->toDateTimeImmutable()),
            ]);

            if ($taken === 0) {
                return false;
            }

            $work();

            return true;
        });
    }
}
