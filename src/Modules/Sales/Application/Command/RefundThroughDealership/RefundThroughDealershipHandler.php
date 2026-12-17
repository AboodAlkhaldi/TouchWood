<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Command\RefundThroughDealership;

use Modules\Sales\Application\Order\MoneyRecording;
use Modules\Sales\Application\Order\OrderAccess;
use Modules\Sales\Application\SalesPermissions;
use Modules\Sales\Domain\Exception\SalesError;
use Modules\Sales\Domain\Model\MoneyRecord;
use Shared\Application\Unauthorized;

/**
 * **Refund through the dealership** (changes-2026-12.md §3.6 #2, §3.7 returns, Q1 (a)): a refund of the way `DEALERSHIP`
 * on an order whose money goes to its dealership - a return's refund on such an order is recorded so - never above what
 * the order holds, by staff holding `sales.payment.record` in the order's store, through `MoneyRecording`.
 */
final readonly class RefundThroughDealershipHandler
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
    public function handle(RefundThroughDealership $command): string
    {
        [$orderId, , $staffId] = $this->access->authorize(self::PERMISSION, $command->orderId);

        return $this->money->record(MoneyRecord::REFUND, $orderId, $staffId, $command->amount, MoneyRecording::DEALERSHIP, null, $command->note, $command->happenedOn, $command->requestId);
    }
}
