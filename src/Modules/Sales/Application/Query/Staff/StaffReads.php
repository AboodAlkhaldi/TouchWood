<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Staff;

/**
 * What staff read of a store's orders (sales.md §3: `sales.order.view`), in SQL behind this interface
 * (`Infrastructure/Eloquent/DatabaseStaffReads`). The caller has already narrowed the stores to those the
 * reader covers.
 */
interface StaffReads
{
    public const string ALL = 'ALL';

    /** Holding less than is due. */
    public const string UNPAID = 'UNPAID';

    /** Flagged short of stock. */
    public const string SHORT = 'SHORT';

    /** Waiting for staff's decision. */
    public const string WAITING_APPROVAL = 'WAITING_APPROVAL';

    /** Approved, not shipped. */
    public const string TO_SHIP = 'TO_SHIP';

    /** Shipped, not yet delivered nor come back. */
    public const string SHIPPED = 'SHIPPED';

    /** Paid by bank transfer, a document uploaded, still holding less than is due. */
    public const string TRANSFERS_TO_CHECK = 'TRANSFERS_TO_CHECK';

    /** A dealership order with no dealership yet, still open: "Delivery to be arranged" (changes-2026-12.md §3.4 #4). */
    public const string TO_ARRANGE = 'TO_ARRANGE';

    public const array FILTERS = [self::ALL, self::UNPAID, self::SHORT, self::WAITING_APPROVAL, self::TO_SHIP, self::SHIPPED, self::TRANSFERS_TO_CHECK, self::TO_ARRANGE];

    /**
     * Orders of these stores (null: every store), newest first, after the order with that id; `$q` an order
     * number, a customer's name (as placed) or a phone's digits, any part of it; `$customerId` one customer's.
     *
     * @param  list<string>|null  $storeIds
     * @return list<array<string, mixed>>
     */
    public function orders(?array $storeIds, string $filter, ?string $afterOrderId, int $limit, ?string $q = null, ?string $customerId = null): array;

    /**
     * How many orders each filter lists for these stores (null: every store) and this search - every one of
     * FILTERS, ALL included - in one query (round 3 #11: a count on each tab).
     *
     * @param  list<string>|null  $storeIds
     * @return array<string, int>
     */
    public function counts(?array $storeIds, ?string $q = null): array;

    /** @return array<string, mixed>|null */
    public function order(string $orderId): ?array;

    /** @return list<array<string, mixed>> payments and refunds, oldest first, each with `kind` PAYMENT or REFUND */
    public function money(string $orderId): array;

    /** @return list<array<string, mixed>> the order's history, oldest first */
    public function history(string $orderId): array;

    /** @return list<array<string, mixed>> the order's edits, oldest first */
    public function edits(string $orderId): array;

    /** @return list<array<string, mixed>> the sizes ticked as reduced in the provider */
    public function ticks(string $orderId): array;

    /** @return list<array<string, mixed>> the transfer documents, in their order */
    public function transferDocuments(string $orderId): array;

    /**
     * Those of these stores holding an unfinished order (§1.12): one waiting or approved, one whose payment is
     * unpaid, partly paid or due a refund, or one with a return not yet completed, refused, withdrawn or closed.
     *
     * @param  list<string>  $storeIds
     * @return list<string>
     */
    public function storesWithUnfinished(array $storeIds): array;
}
