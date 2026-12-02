<?php

declare(strict_types=1);

namespace Modules\Promotions\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Promotions\Application\Query\CouponRow;
use Modules\Promotions\Application\Query\CouponStates;
use Modules\Promotions\Application\Query\MarketingQueries;
use Modules\Promotions\Application\Query\SegmentRow;
use Modules\Promotions\Public\Enums\CouponEligibility;
use Modules\Promotions\Public\Enums\CouponState;
use Modules\Promotions\Public\Enums\DiscountKind;
use Modules\Promotions\Public\Enums\SegmentAudience;
use Modules\Promotions\Public\Enums\SegmentRule;
use Modules\Promotions\Public\Enums\SegmentType;
use Shared\Domain\ValueObject\Money;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/** `MarketingQueries` in SQL, each page one query (§1.8, handoff §5.4). */
final readonly class DatabaseMarketingQueries implements MarketingQueries
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function coupons(StoreId $store, ?CouponState $state, ?string $codeStart, ?DateTimeImmutable $beforeAt, ?string $beforeId, int $limit, DateTimeImmutable $now): array
    {
        $at = Moment::of($now);
        $ended = fn (Builder $query) => $query->where(fn (Builder $q) => $q->whereNotNull('ends_at')->where('ends_at', '<=', $at))
            ->orWhere(fn (Builder $q) => $q->whereNotNull('max_uses_total')->whereColumn('uses_total', '>=', 'max_uses_total'));
        $notEnded = fn (Builder $query) => $query->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at))
            ->where(fn (Builder $q) => $q->whereNull('max_uses_total')->orWhereColumn('uses_total', '<', 'max_uses_total'));

        $query = $this->db->table('promotions.coupons')->where('store_id', $store->value);

        match ($state) {
            CouponState::Ended => $query->where($ended),
            CouponState::Inactive => $query->where($notEnded)->where('active', false),
            CouponState::Scheduled => $query->where($notEnded)->where('active', true)->where('starts_at', '>', $at),
            CouponState::Active => $query->where($notEnded)->where('active', true)->where('starts_at', '<=', $at),
            null => null,
        };

        if ($codeStart !== null) {
            // Codes are Latin letters, digits and hyphens, stored in capitals (§1.1): anything else can
            // start none — and never reaches LIKE as a wildcard (the handler reads it as typed first).
            if (preg_match('/\A[A-Z0-9-]{1,30}\z/', $codeStart) !== 1) {
                return [];
            }

            $query->where('code', 'like', $codeStart.'%');
        }

        if ($beforeAt !== null && $beforeId !== null) {
            $query->whereRowValues(['created_at', 'id'], '<', [Moment::of($beforeAt), strtolower($beforeId)]);
        }

        return array_values(array_map(
            static fn (stdClass $row): CouponRow => self::toRow($row, $now),
            $query->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get()->all(),
        ));
    }

    public function couponCounts(StoreId $store, ?string $codeStart, DateTimeImmutable $now): array
    {
        $counts = array_fill_keys(array_map(static fn (CouponState $state): string => $state->value, CouponState::cases()), 0);

        if ($codeStart !== null && preg_match('/\A[A-Z0-9-]{1,30}\z/', $codeStart) !== 1) {
            return $counts;
        }

        $at = Moment::of($now);
        // One query, each coupon's state worked out as CouponStates::of does: ended, then off, then not started, else active.
        $query = $this->db->table('promotions.coupons')->where('store_id', $store->value)
            ->selectRaw("CASE WHEN (ends_at IS NOT NULL AND ends_at <= ?) OR (max_uses_total IS NOT NULL AND uses_total >= max_uses_total) THEN 'ENDED'"
                ." WHEN NOT active THEN 'INACTIVE' WHEN starts_at > ? THEN 'SCHEDULED' ELSE 'ACTIVE' END AS state", [$at, $at])
            ->selectRaw('count(*) AS total')
            ->groupByRaw('1');

        if ($codeStart !== null) {
            $query->where('code', 'like', $codeStart.'%');
        }

        foreach ($query->get()->all() as $row) {
            /** @var stdClass $row */
            $counts[(string) $row->state] = (int) $row->total;
        }

        return $counts;
    }

    public function couponRow(StoreId $store, string $couponId, DateTimeImmutable $now): ?CouponRow
    {
        $row = $this->db->table('promotions.coupons')->where('store_id', $store->value)->where('id', strtolower($couponId))->first();

        return $row instanceof stdClass ? self::toRow($row, $now) : null;
    }

    public function assignedCount(string $couponId): int
    {
        return $this->db->table('promotions.coupon_assignments')->where('coupon_id', $couponId)->count();
    }

    public function uses(string $couponId, ?DateTimeImmutable $beforeAt, ?int $beforeId, int $limit): array
    {
        $query = $this->db->table('promotions.coupon_uses')->where('coupon_id', $couponId);

        if ($beforeAt !== null && $beforeId !== null) {
            $query->whereRowValues(['used_at', 'id'], '<', [Moment::of($beforeAt), $beforeId]);
        }

        return array_values(array_map(static fn (stdClass $row): array => [
            'id' => (int) $row->id,
            'orderNumber' => (string) $row->order_number,
            'customerId' => (string) $row->customer_id,
            'discountMinor' => (int) $row->discount_minor,
            'usedAt' => CarbonImmutable::parse((string) $row->used_at),
        ], $query->orderByDesc('used_at')->orderByDesc('id')->limit($limit)->get(['id', 'order_number', 'customer_id', 'discount_minor', 'used_at'])->all()));
    }

    public function assignments(string $couponId, ?DateTimeImmutable $beforeAt, ?string $beforeCustomerId, int $limit): array
    {
        $query = $this->db->table('promotions.coupon_assignments as a')
            ->leftJoin('promotions.segments as s', 's.id', '=', 'a.segment_id')
            ->where('a.coupon_id', $couponId)
            ->select(['a.customer_id', 'a.assigned_at', 'a.segment_id', 's.name_ar', 's.name_en'])
            ->selectSub(fn (Builder $uses) => $uses->from('promotions.coupon_uses as u')->selectRaw('count(*)')
                ->whereColumn('u.coupon_id', 'a.coupon_id')->whereColumn('u.customer_id', 'a.customer_id'), 'uses');

        if ($beforeAt !== null && $beforeCustomerId !== null) {
            $query->whereRowValues(['a.assigned_at', 'a.customer_id'], '<', [Moment::of($beforeAt), strtolower($beforeCustomerId)]);
        }

        return array_values(array_map(static fn (stdClass $row): array => [
            'customerId' => (string) $row->customer_id,
            'assignedAt' => CarbonImmutable::parse((string) $row->assigned_at),
            'segmentId' => $row->segment_id === null ? null : (string) $row->segment_id,
            'segmentNameAr' => $row->name_ar === null ? null : (string) $row->name_ar,
            'segmentNameEn' => $row->name_en === null ? null : (string) $row->name_en,
            'uses' => (int) $row->uses,
        ], $query->orderByDesc('a.assigned_at')->orderByDesc('a.customer_id')->limit($limit)->get()->all()));
    }

    public function segments(StoreId $store, ?DateTimeImmutable $beforeAt, ?string $beforeId, int $limit): array
    {
        $query = $this->db->table('promotions.segments as s')
            ->where('s.store_id', $store->value)
            ->select('s.*')
            ->selectSub(fn (Builder $members) => $members->from('promotions.segment_members as m')->selectRaw('count(*)')->whereColumn('m.segment_id', 's.id'), 'member_count');

        if ($beforeAt !== null && $beforeId !== null) {
            $query->whereRowValues(['s.created_at', 's.id'], '<', [Moment::of($beforeAt), strtolower($beforeId)]);
        }

        return array_values(array_map(self::toSegmentRow(...), $query->orderByDesc('s.created_at')->orderByDesc('s.id')->limit($limit)->get()->all()));
    }

    public function segmentsById(StoreId $store, ?string $beforeId, int $limit): array
    {
        $query = $this->db->table('promotions.segments as s')
            ->where('s.store_id', $store->value)
            ->select('s.*')
            ->selectSub(fn (Builder $members) => $members->from('promotions.segment_members as m')->selectRaw('count(*)')->whereColumn('m.segment_id', 's.id'), 'member_count')
            ->when($beforeId !== null, fn (Builder $page) => $page->where('s.id', '<', $beforeId))
            ->orderByDesc('s.id')
            ->limit($limit);

        return array_values(array_map(self::toSegmentRow(...), $query->get()->all()));
    }

    public function segmentRow(StoreId $store, string $segmentId): ?SegmentRow
    {
        $row = $this->db->table('promotions.segments as s')
            ->where('s.store_id', $store->value)
            ->where('s.id', strtolower($segmentId))
            ->select('s.*')
            ->selectSub(fn (Builder $members) => $members->from('promotions.segment_members as m')->selectRaw('count(*)')->whereColumn('m.segment_id', 's.id'), 'member_count')
            ->first();

        return $row instanceof stdClass ? self::toSegmentRow($row) : null;
    }

    public function members(string $segmentId, ?string $afterCustomerId, int $limit): array
    {
        return array_values(array_map(static fn (stdClass $row): array => [
            'customerId' => (string) $row->customer_id,
            'addedAt' => CarbonImmutable::parse((string) $row->added_at),
        ], $this->db->table('promotions.segment_members')
            ->where('segment_id', $segmentId)
            ->when($afterCustomerId !== null, fn (Builder $query) => $query->where('customer_id', '>', strtolower((string) $afterCustomerId)))
            ->orderBy('customer_id')
            ->limit($limit)
            ->get(['customer_id', 'added_at'])
            ->all()));
    }

    public function assignedTo(StoreId $store, string $customerId, DateTimeImmutable $now): array
    {
        return array_values(array_map(static fn (stdClass $row): array => [
            'row' => self::toRow($row, $now),
            'cap' => $row->cap_minor === null ? null : (int) $row->cap_minor,
            'minimum' => $row->minimum_minor === null ? null : (int) $row->minimum_minor,
            'maxUsesPerCustomer' => $row->max_uses_per_customer === null ? null : (int) $row->max_uses_per_customer,
            'usesByMe' => (int) $row->uses_by_me,
        ], $this->db->table('promotions.coupons as c')
            ->join('promotions.coupon_assignments as a', fn ($join) => $join->on('a.coupon_id', '=', 'c.id')->where('a.customer_id', '=', $customerId))
            ->where('c.store_id', $store->value)
            ->select('c.*')
            ->selectSub(fn (Builder $uses) => $uses->from('promotions.coupon_uses as u')->selectRaw('count(*)')
                ->whereColumn('u.coupon_id', 'c.id')->where('u.customer_id', $customerId), 'uses_by_me')
            ->orderBy('c.ends_at')
            ->orderBy('c.id')
            ->get()
            ->all()));
    }

    private static function toSegmentRow(stdClass $row): SegmentRow
    {
        return new SegmentRow(
            (string) $row->id,
            (string) $row->store_id,
            (string) $row->name_ar,
            (string) $row->name_en,
            SegmentType::from((string) $row->type),
            SegmentAudience::from((string) $row->audience),
            $row->rule === null ? null : SegmentRule::from((string) $row->rule),
            $row->rule_months === null ? null : (int) $row->rule_months,
            $row->rule_orders === null ? null : (int) $row->rule_orders,
            (int) $row->member_count,
            $row->refreshed_at === null ? null : CarbonImmutable::parse((string) $row->refreshed_at),
            CarbonImmutable::parse((string) $row->created_at),
        );
    }

    private static function toRow(stdClass $row, DateTimeImmutable $now): CouponRow
    {
        $currency = (string) $row->currency_code;
        $startsAt = CarbonImmutable::parse((string) $row->starts_at);
        $endsAt = $row->ends_at === null ? null : CarbonImmutable::parse((string) $row->ends_at);
        $maxUsesTotal = $row->max_uses_total === null ? null : (int) $row->max_uses_total;

        return new CouponRow(
            (string) $row->id,
            (string) $row->store_id,
            (string) $row->code,
            (string) $row->name_ar,
            (string) $row->name_en,
            CouponEligibility::from((string) $row->eligibility),
            DiscountKind::from((string) $row->discount_kind),
            $row->percent === null ? null : (int) $row->percent,
            $row->amount_minor === null ? null : Money::of((int) $row->amount_minor, $currency),
            $row->cap_minor === null ? null : Money::of((int) $row->cap_minor, $currency),
            $currency,
            $startsAt,
            $endsAt,
            (int) $row->uses_total,
            $maxUsesTotal,
            (bool) $row->active,
            CouponStates::of((bool) $row->active, $startsAt, $endsAt, (int) $row->uses_total, $maxUsesTotal, $now),
            CarbonImmutable::parse((string) $row->created_at),
        );
    }

    public function usesIn(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $row = $this->db->table('promotions.coupon_uses')
            ->where('store_id', $store->value)->where('used_at', '>=', Moment::of($from))->where('used_at', '<', Moment::of($to))
            ->selectRaw('count(*) AS uses, coalesce(sum(discount_minor), 0) AS discount')
            ->first();

        return $row instanceof stdClass ? [(int) $row->uses, (int) $row->discount] : [0, 0];
    }

    public function assignedBy(string $assignmentId, ?string $after, int $limit): array
    {
        return array_values(array_map(strval(...), $this->db->table('promotions.coupon_assignments')
            ->where('assignment_id', $assignmentId)
            ->when($after !== null, fn (Builder $query) => $query->where('customer_id', '>', $after))
            ->orderBy('customer_id')->limit($limit)->pluck('customer_id')->all()));
    }
}
