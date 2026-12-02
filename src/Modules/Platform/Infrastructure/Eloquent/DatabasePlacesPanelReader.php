<?php

declare(strict_types=1);

namespace Modules\Platform\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Platform\Application\Query\PlacesPanelReader;

/**
 * One query per read, the counts worked out by the database (platform.md §4.3 B1–B4).
 */
final readonly class DatabasePlacesPanelReader implements PlacesPanelReader
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function countries(): array
    {
        $regions = $this->db->table('platform.places as region')
            ->selectRaw('count(*)')
            ->whereColumn('region.country_code', 'country.country_code')
            ->where('region.kind', 'REGION')
            ->where('region.retired', false);

        $cities = $this->db->table('platform.places as city')
            ->join('platform.places as region', 'region.id', '=', 'city.parent_id')
            ->selectRaw('count(*)')
            ->whereColumn('city.country_code', 'country.country_code')
            ->where('city.kind', 'CITY')
            ->where('city.retired', false)
            ->where('region.retired', false);

        $rows = $this->db->table('platform.address_countries as country')
            ->select('country.country_code', 'country.retired')
            ->selectSub($regions, 'regions')
            ->selectSub($cities, 'cities')
            ->orderBy('country.country_code')
            ->get();

        $countries = [];

        foreach ($rows as $row) {
            $countries[] = [
                'code' => (string) $row->country_code,
                'retired' => (bool) $row->retired,
                'regions' => (int) $row->regions,
                'cities' => (int) $row->cities,
            ];
        }

        return $countries;
    }

    public function level(string $countryCode, ?string $parentId): array
    {
        $rows = $this->db->table('platform.places as place')
            ->select('place.id', 'place.kind', 'place.name', 'place.retired')
            ->selectRaw(<<<'SQL'
                CASE place.kind WHEN 'REGION' THEN
                    (SELECT count(*) FROM platform.places city WHERE city.parent_id = place.id AND NOT city.retired)
                ELSE 0 END AS cities,
                CASE place.kind
                    WHEN 'REGION' THEN
                        (SELECT count(*) FROM platform.places district
                            JOIN platform.places city ON city.id = district.parent_id
                            WHERE city.parent_id = place.id AND NOT city.retired AND NOT district.retired)
                    WHEN 'CITY' THEN
                        (SELECT count(*) FROM platform.places district WHERE district.parent_id = place.id AND NOT district.retired)
                    ELSE 0
                END AS districts
                SQL)
            ->where('place.country_code', $countryCode)
            // Two statements, not one with a CASE: each then uses parent_id's index.
            ->when(
                $parentId === null,
                static fn (Builder $top) => $top->whereNull('place.parent_id'),
                static fn (Builder $under) => $under->where('place.parent_id', $parentId),
            )
            ->orderBy('place.id')
            ->get();

        $places = [];

        foreach ($rows as $row) {
            /** @var array{ar: string, en: string} $name */
            $name = json_decode((string) $row->name, true, flags: JSON_THROW_ON_ERROR);
            $places[] = [
                'id' => (string) $row->id,
                'kind' => (string) $row->kind,
                'ar' => $name['ar'],
                'en' => $name['en'],
                'retired' => (bool) $row->retired,
                'cities' => (int) $row->cities,
                'districts' => (int) $row->districts,
            ];
        }

        return $places;
    }

    public function shipsTo(): array
    {
        $byStore = [];

        foreach ($this->db->table('platform.store_countries')->orderBy('country_code')->get(['store_id', 'country_code']) as $row) {
            $byStore[(string) $row->store_id][] = (string) $row->country_code;
        }

        return $byStore;
    }
}
