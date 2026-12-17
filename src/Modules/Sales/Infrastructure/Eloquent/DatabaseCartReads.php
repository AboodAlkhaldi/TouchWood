<?php

declare(strict_types=1);

namespace Modules\Sales\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Sales\Application\Query\Staff\CartPlace;
use Modules\Sales\Application\Query\Staff\CartReads;
use stdClass;

/** `CartReads` in SQL (changes-2026-12.md §4.2). */
final readonly class DatabaseCartReads implements CartReads
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function ofStore(string $storeId, ?CartPlace $after, int $limit): array
    {
        $query = $this->carts()->where('c.store_id', $storeId)->limit($limit);

        if ($after !== null) {
            $query->whereRaw('(c.updated_at, c.id) < (?::timestamptz, ?)', [$after->at, $after->id]);
        }

        return $this->rows($query);
    }

    public function ofCustomer(string $customerId, ?array $storeIds): array
    {
        $query = $this->carts()->where('c.customer_id', $customerId);

        if ($storeIds !== null) {
            $query->whereIn('c.store_id', $storeIds);
        }

        return $this->rows($query);
    }

    public function linesOf(array $cartIds): array
    {
        $lines = [];

        if ($cartIds === []) {
            return $lines;
        }

        foreach ($this->db->table('sales.cart_lines')->whereIn('cart_id', $cartIds)->orderBy('added_at')->orderBy('variant_id')->get(['cart_id', 'variant_id', 'sale_mode', 'quantity']) as $row) {
            $lines[(string) $row->cart_id][] = ['variant_id' => (string) $row->variant_id, 'sale_mode' => (string) $row->sale_mode, 'quantity' => (int) $row->quantity];
        }

        return $lines;
    }

    /** A signed-in customer's carts that hold a line, the last change first: one row a cart with its lines counted. */
    private function carts(): Builder
    {
        return $this->db->table('sales.carts AS c')
            ->join('sales.cart_lines AS l', 'l.cart_id', '=', 'c.id')
            ->whereNotNull('c.customer_id')
            ->groupBy('c.id')
            ->orderByDesc('c.updated_at')->orderByDesc('c.id')
            ->selectRaw('c.id, c.store_id, c.customer_id, c.updated_at, count(*) AS line_count, sum(l.quantity) AS pieces');
    }

    /**
     * @return list<array{id: string, store_id: string, customer_id: string, updated_at: string, line_count: int, pieces: int}>
     */
    private function rows(Builder $query): array
    {
        return array_values(array_map(static fn (stdClass $row): array => [
            'id' => (string) $row->id, 'store_id' => (string) $row->store_id, 'customer_id' => (string) $row->customer_id,
            'updated_at' => (string) $row->updated_at, 'line_count' => (int) $row->line_count, 'pieces' => (int) $row->pieces,
        ], $query->get()->all()));
    }
}
