<?php

declare(strict_types=1);

namespace Modules\Sales\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Sales\Domain\Model\Quote;
use Modules\Sales\Domain\Repository\Quotes;
use stdClass;

/** `Quotes` in SQL, no Eloquent model (sales.md §5). */
final readonly class DatabaseQuotes implements Quotes
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function add(Quote $quote): void
    {
        $this->db->table('sales.quotes')->insert([
            'id' => $quote->id,
            'store_id' => $quote->storeId,
            'customer_id' => $quote->customerId,
            'address_id' => $quote->addressId,
            'coupon_code' => $quote->couponCode,
            'use_points' => $quote->usePoints,
            'points_asked' => $quote->pointsAsked,
            'way_to_pay' => $quote->wayToPay,
            'result' => json_encode($quote->result, JSON_THROW_ON_ERROR),
            'expires_at' => Moment::of($quote->expiresAt),
            'created_at' => Moment::of($quote->createdAt),
            'cart_version' => $quote->cartVersion,
            'staff_id' => $quote->staffId,
        ]);
    }

    public function find(string $quoteId): ?Quote
    {
        return $this->read(strtolower($quoteId), false);
    }

    public function latestFor(string $storeId, string $customerId, string $addressId, string $wayToPay, bool $usePoints, ?int $pointsAsked, int $cartVersion, DateTimeImmutable $after): ?Quote
    {
        return $this->quote($this->db->table('sales.quotes')
            ->where('store_id', strtolower($storeId))->where('customer_id', strtolower($customerId))->where('address_id', strtolower($addressId))
            ->where('way_to_pay', $wayToPay)->where('use_points', $usePoints)->where('points_asked', $pointsAsked)
            ->where('cart_version', $cartVersion)->where('expires_at', '>', Moment::of($after))
            // The customer's own: one staff built for them is never reused by their checkout (changes-2026-12.md §4.3).
            ->whereNull('staff_id')
            ->orderByDesc('id')->first());
    }

    public function lock(string $quoteId): ?Quote
    {
        return $this->read(strtolower($quoteId), true);
    }

    private function read(string $quoteId, bool $lock): ?Quote
    {
        $query = $this->db->table('sales.quotes')->where('id', $quoteId);

        return $this->quote(($lock ? $query->lockForUpdate() : $query)->first());
    }

    private function quote(?object $row): ?Quote
    {
        if (! $row instanceof stdClass) {
            return null;
        }

        /** @var array<string, mixed> $result */
        $result = json_decode((string) $row->result, true, 512, JSON_THROW_ON_ERROR);

        return new Quote(
            (string) $row->id,
            (string) $row->store_id,
            (string) $row->customer_id,
            (string) $row->address_id,
            $row->coupon_code === null ? null : (string) $row->coupon_code,
            (bool) $row->use_points,
            $row->points_asked === null ? null : (int) $row->points_asked,
            (string) $row->way_to_pay,
            $result,
            CarbonImmutable::parse((string) $row->expires_at),
            CarbonImmutable::parse((string) $row->created_at),
            (int) $row->cart_version,
            $row->staff_id === null ? null : (string) $row->staff_id,
        );
    }

    public function deleteExpiredBefore(DateTimeImmutable $at): int
    {
        // A placed quote stays with its order: placing again answers the order placed from it (§1.3). One
        // being placed now is locked and left alone, so its order is never missed for a deleted quote.
        return $this->db->table('sales.quotes')->whereIn('id', $this->db->table('sales.quotes AS q')->select('q.id')
            ->where('q.expires_at', '<', Moment::of($at))
            ->whereNotExists(fn (Builder $orders) => $orders->selectRaw('1')->from('sales.orders AS o')->whereColumn('o.quote_id', 'q.id'))
            ->whereNotExists(fn (Builder $tries) => $tries->selectRaw('1')->from('sales.checkout_tries AS t')->whereColumn('t.quote_id', 'q.id')->where('t.state', '<>', 'RELEASED'))
            ->lock('FOR UPDATE SKIP LOCKED'))->delete();
    }
}
