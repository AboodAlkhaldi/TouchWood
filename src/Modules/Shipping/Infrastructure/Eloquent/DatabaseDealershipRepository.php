<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Str;
use Modules\Shipping\Domain\Model\DealershipOrderSide;
use Modules\Shipping\Domain\Repository\DealershipRepository;
use Modules\Shipping\Public\Enums\DeliveryMode;
use Shared\Infrastructure\Persistence\Ulids;
use stdClass;

final readonly class DatabaseDealershipRepository implements DealershipRepository
{
    private const int CHUNK = 1000;

    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function lockStore(string $storeId): void
    {
        $this->db->select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['shipping:dealerships:'.strtolower($storeId)], false);
    }

    public function mode(string $storeId): array
    {
        $row = $this->db->table('shipping.delivery_modes')->where('store_id', strtolower($storeId))->first(['mode', 'staff_contact_only']);

        return $row instanceof stdClass
            ? ['mode' => DeliveryMode::from((string) $row->mode), 'staffContactOnly' => (bool) $row->staff_contact_only]
            : ['mode' => DeliveryMode::Carriers, 'staffContactOnly' => false];
    }

    public function dealershipStores(array $storeIds): array
    {
        return array_values(array_map(strval(...), $this->db->table('shipping.delivery_modes')
            ->whereIn('store_id', array_map(strtolower(...), $storeIds))->where('mode', DeliveryMode::Dealerships->value)
            ->orderBy('store_id')->pluck('store_id')->all()));
    }

    public function saveMode(string $storeId, DeliveryMode $mode, bool $staffContactOnly, ?string $staffId): void
    {
        $this->db->table('shipping.delivery_modes')->upsert(
            [['store_id' => strtolower($storeId), 'mode' => $mode->value, 'staff_contact_only' => $staffContactOnly, 'updated_by' => $staffId, 'updated_at' => CarbonImmutable::now()]],
            ['store_id'],
            ['mode', 'staff_contact_only', 'updated_by', 'updated_at'],
        );
    }

    public function orderSide(string $storeId, string $partnerId): ?DealershipOrderSide
    {
        $partnerId = strtolower(trim($partnerId));

        if (! Ulids::valid($partnerId)) {
            return null;
        }

        $row = $this->db->table('shipping.dealerships')->where('partner_id', $partnerId)->where('store_id', strtolower($storeId))->first();

        if (! $row instanceof stdClass) {
            return null;
        }

        $areas = [];

        foreach ($this->db->table('shipping.dealership_areas as a')
            ->leftJoin('shipping.dealership_fee_groups as g', 'g.id', '=', 'a.fee_group_id')
            ->where('a.partner_id', $partnerId)
            ->orderBy('a.id')
            ->get(['a.place_id', 'g.amount_minor']) as $area) {
            $areas[(string) $area->place_id] = $area->amount_minor === null ? null : (int) $area->amount_minor;
        }

        return DealershipOrderSide::of($partnerId, (string) $row->store_id, self::emails($row->emails), (string) $row->email_locale, (bool) $row->active, $row->notes === null ? null : (string) $row->notes, $areas, (int) $row->version);
    }

    public function facts(string $storeId, string $partnerId): ?array
    {
        $partnerId = strtolower(trim($partnerId));

        if (! Ulids::valid($partnerId)) {
            return null;
        }

        $row = $this->db->table('shipping.dealerships')->where('partner_id', $partnerId)->where('store_id', strtolower($storeId))->first(['emails', 'email_locale', 'active']);

        return $row instanceof stdClass ? ['emails' => self::emails($row->emails), 'emailLocale' => (string) $row->email_locale, 'active' => (bool) $row->active] : null;
    }

    public function summaries(string $storeId): array
    {
        $summaries = [];

        foreach ($this->db->table('shipping.dealerships as d')
            ->where('d.store_id', strtolower($storeId))
            ->select(['d.partner_id', 'd.emails', 'd.email_locale', 'd.active'])
            ->selectSub(fn ($areas) => $areas->from('shipping.dealership_areas as a')->whereColumn('a.partner_id', 'd.partner_id')->selectRaw('count(*)'), 'areas')
            ->get() as $row) {
            $summaries[(string) $row->partner_id] = ['emails' => self::emails($row->emails), 'emailLocale' => (string) $row->email_locale, 'active' => (bool) $row->active, 'areas' => (int) $row->areas];
        }

        return $summaries;
    }

    public function areaHolders(string $storeId): array
    {
        $holders = [];

        foreach ($this->db->table('shipping.dealership_areas')->where('store_id', strtolower($storeId))->get(['place_id', 'partner_id']) as $row) {
            $holders[(string) $row->place_id] = (string) $row->partner_id;
        }

        return $holders;
    }

    public function release(string $storeId, array $placeIds): void
    {
        foreach (array_chunk($placeIds, self::CHUNK) as $chunk) {
            $this->db->table('shipping.dealership_areas')->where('store_id', strtolower($storeId))->whereIn('place_id', $chunk)->delete();
        }
    }

    public function remove(string $storeId, string $partnerId): ?DealershipOrderSide
    {
        $was = $this->orderSide($storeId, $partnerId);

        if ($was !== null) {
            // The areas and the fee groups go with it (their keys cascade).
            $this->db->table('shipping.dealerships')->where('store_id', strtolower($storeId))->where('partner_id', $was->partnerId)->delete();
        }

        return $was;
    }

    public function save(DealershipOrderSide $side, string $currencyCode, ?string $staffId): void
    {
        $now = CarbonImmutable::now();
        $row = [
            'store_id' => $side->storeId,
            'emails' => json_encode($side->emails, JSON_THROW_ON_ERROR),
            'email_locale' => $side->emailLocale,
            'active' => $side->active,
            'notes' => $side->notes,
            'version' => $side->version,
            'updated_by' => $staffId,
            'updated_at' => $now,
        ];

        $own = fn () => $this->db->table('shipping.dealerships')->where('store_id', $side->storeId)->where('partner_id', $side->partnerId);

        if ($own()->exists()) {
            $own()->update($row);
        } else {
            $this->db->table('shipping.dealerships')->insert(['partner_id' => $side->partnerId, ...$row, 'created_by' => $staffId, 'created_at' => $now]);
        }

        // The areas and fee groups are written whole: the old ones go (the groups' key takes their areas), the new ones in.
        $this->db->table('shipping.dealership_areas')->where('partner_id', $side->partnerId)->delete();
        $this->db->table('shipping.dealership_fee_groups')->where('partner_id', $side->partnerId)->delete();
        $groupOf = [];

        foreach ($side->feeGroups() as $amount => $placeIds) {
            $id = strtolower((string) Str::ulid());
            $this->db->table('shipping.dealership_fee_groups')->insert(['id' => $id, 'partner_id' => $side->partnerId, 'store_id' => $side->storeId, 'amount_minor' => $amount, 'currency_code' => $currencyCode]);

            foreach ($placeIds as $placeId) {
                $groupOf[$placeId] = $id;
            }
        }

        $rows = [];

        foreach (array_keys($side->areas) as $placeId) {
            $rows[] = ['store_id' => $side->storeId, 'partner_id' => $side->partnerId, 'place_id' => (string) $placeId, 'fee_group_id' => $groupOf[(string) $placeId] ?? null];
        }

        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            $this->db->table('shipping.dealership_areas')->insert($chunk);
        }
    }

    public function serving(string $storeId, array $placeIds): array
    {
        $placeIds = array_values(array_filter(array_map(static fn (string $id): string => strtolower(trim($id)), $placeIds), Ulids::valid(...)));

        if ($placeIds === []) {
            return [];
        }

        /** @var list<stdClass> $rows */
        $rows = $this->db->table('shipping.dealership_areas as a')
            ->join('shipping.dealerships as d', static fn (JoinClause $join) => $join->on('d.partner_id', '=', 'a.partner_id')->where('d.active', true))
            ->leftJoin('shipping.dealership_fee_groups as g', 'g.id', '=', 'a.fee_group_id')
            ->where('a.store_id', strtolower($storeId))
            ->whereIn('a.place_id', $placeIds)
            ->get(['a.partner_id', 'a.place_id', 'd.emails', 'd.email_locale', 'g.amount_minor', 'g.currency_code'])
            ->all();

        $found = array_map(static fn (stdClass $row): array => [
            'partnerId' => (string) $row->partner_id,
            'placeId' => (string) $row->place_id,
            'emails' => self::emails($row->emails),
            'emailLocale' => (string) $row->email_locale,
            'feeMinor' => $row->amount_minor === null ? null : (int) $row->amount_minor,
            'currencyCode' => $row->currency_code === null ? null : (string) $row->currency_code,
        ], $rows);

        // The most specific place first: the city's dealership wins over its region's (P26).
        usort($found, static fn (array $a, array $b): int => array_search($a['placeId'], $placeIds, true) <=> array_search($b['placeId'], $placeIds, true));

        return $found;
    }

    /** @return list<string> */
    private static function emails(mixed $stored): array
    {
        $emails = is_string($stored) ? json_decode($stored, true) : null;

        return is_array($emails) ? array_values(array_filter($emails, is_string(...))) : [];
    }
}
