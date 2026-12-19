<?php

declare(strict_types=1);

namespace Modules\Sales\Domain\Repository;

use DateTimeImmutable;
use Modules\Sales\Domain\Model\MoneyRecord;

/** The payments and refunds recorded against orders (sales.md §1.9): written once, voided once at most. */
interface MoneyRecords
{
    /** The record of this kind a form's request id made already; null when none. */
    public function byRequest(string $kind, string $requestId): ?MoneyRecord;

    public function add(MoneyRecord $record): void;

    /** Whether this Payments' transaction is recorded already: twice is once (§9.5 #7). */
    public function hasOnline(string $reference): bool;

    /** Whether the order holds a payment or a refund of the way `DEALERSHIP` not voided (changes-2026-12.md §3.6). */
    public function hasDealershipMoney(string $orderId): bool;

    /** The order a record belongs to; null when there is no such record. */
    public function orderOf(string $kind, string $recordId): ?string;

    /** The record, its row locked until the transaction ends. */
    public function lock(string $kind, string $recordId): ?MoneyRecord;

    public function void(string $kind, string $recordId, string $by, string $reason, DateTimeImmutable $at): void;
}
