<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Eloquent;

use Shared\Infrastructure\Persistence\Ulids;

/**
 * Many ids read in `whereIn` chunks of 30,000: a whole store's sizes in one query, under PostgreSQL's
 * 65,535 parameters. Only ULIDs pass, lower-cased as every id is kept; anything else
 * matches no row.
 */
final class IdChunks
{
    private const int SIZE = 30000;

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function valid(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (string $id): string => strtolower(trim($id)), $ids),
            Ulids::valid(...),
        )));
    }

    /**
     * @param  list<string>  $ids
     * @return list<list<string>>
     */
    public static function of(array $ids): array
    {
        return array_chunk(self::valid($ids), self::SIZE);
    }
}
