<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Command\MarkPaidToDealership;

use Modules\Sales\Application\Order\MoneyRecording;
use Modules\Sales\Application\Order\OrderAccess;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\SalesError;
use Modules\Sales\Domain\Model\MoneyRecord;
use Shared\Application\Unauthorized;

/**
 * **Paid to the dealership** (changes-2026-12.md §3.6 #1, P25): a payment of the way `DEALERSHIP` on an order whose money
 * goes to its dealership, once one is assigned - it settles what is due, never money we received - by staff holding
 * `sales.payment.record` in the order's store, through `MoneyRecording`.
 */
final readonly class MarkPaidToDealershipHandler
{
    public const string PERMISSION = SalesPermissions::PAYMENT_RECORD;

    public function __construct(
        private OrderAccess $access,
        private MoneyRecording $money,
    ) {}

    /**
     * @return string the record's id
     *
     * @throws Unauthorized|SalesError
     */
    public function handle(MarkPaidToDealership $command): string
    {
        [$orderId, , $staffId] = $this->access->authorize(self::PERMISSION, $command->orderId);

        return $this->money->record(MoneyRecord::PAYMENT, $orderId, $staffId, $command->amount, MoneyRecording::DEALERSHIP, null, $command->note, $command->happenedOn, $command->requestId);
    }
}
