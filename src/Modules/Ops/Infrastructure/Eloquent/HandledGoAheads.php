<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Modules\Ops\Application\Alerts\DealershipGoAheads;

/**
 * `DealershipGoAheads` in `ops.handled_events` (ops.md §1.12, §5): one row per order and dealership while the go-ahead
 * stands - its key a name-based UUID (`HandledEvents::keyOf`) of `dealership_d1:<orderId>:<partnerId>`, its listener `dealership_d1` - kept twelve
 * months as every handled event.
 */
final readonly class HandledGoAheads implements DealershipGoAheads
{
    public const string LISTENER = 'dealership_d1';

    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function claim(string $orderId, string $partnerId): bool
    {
        return $this->db->table('ops.handled_events')->insertOrIgnore([
            'event_id' => self::key($orderId, $partnerId),
            'listener' => self::LISTENER,
            'handled_at' => Moment::of(CarbonImmutable::now()->toDateTimeImmutable()),
        ]) === 1;
    }

    public function release(string $orderId, string $partnerId): void
    {
        $this->db->table('ops.handled_events')->where('event_id', self::key($orderId, $partnerId))->where('listener', self::LISTENER)->delete();
    }

    private static function key(string $orderId, string $partnerId): string
    {
        return HandledEvents::keyOf('dealership_d1:'.strtolower($orderId).':'.strtolower($partnerId));
    }
}
