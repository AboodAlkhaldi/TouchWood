<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Staff;

/**
 * What staff read of customers' carts (changes-2026-12.md §4.2: `sales.cart.view`), in SQL behind this interface
 * (`Infrastructure/Eloquent/DatabaseCartReads`). Only a signed-in customer's cart with at least one line; a guest's
 * is never read. The caller has already narrowed the stores to those the reader covers.
 */
interface CartReads
{
    /**
     * One store's carts, the last change first, after the place (that cart's last change and id, as the previous
     * page ended, so a cart changed or emptied meanwhile never moves the next page): each with its customer, when it
     * last changed, how many lines it holds and how many pieces in all.
     *
     * @return list<array{id: string, store_id: string, customer_id: string, updated_at: string, line_count: int, pieces: int}>
     */
    public function ofStore(string $storeId, ?CartPlace $after, int $limit): array;

    /**
     * One customer's carts in these stores (null: every store), the last change first.
     *
     * @param  list<string>|null  $storeIds
     * @return list<array{id: string, store_id: string, customer_id: string, updated_at: string, line_count: int, pieces: int}>
     */
    public function ofCustomer(string $customerId, ?array $storeIds): array;

    /**
     * The lines of these carts, in the order added: the size, the sale mode and the pieces.
     *
     * @param  list<string>  $cartIds
     * @return array<string, list<array{variant_id: string, sale_mode: string, quantity: int}>>
     */
    public function linesOf(array $cartIds): array;
}
