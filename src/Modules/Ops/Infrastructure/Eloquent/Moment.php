<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Eloquent;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Query\Builder;

/**
 * A moment as PostgreSQL is given it: in UTC, with its fraction of a second and its offset — Laravel's
 * own date format drops both — as Feedback's, Loyalty's and Promotions' writes do.
 */
final class Moment
{
    public static function of(DateTimeImmutable $at): string
    {
        return $at->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.uP');
    }

    /**
     * An update's value: the later of the row's own column and the moment. A subquery, because a raw
     * update value cannot carry a binding.
     *
     * @param  literal-string  $column
     */
    public static function notBefore(Builder $rows, string $column, DateTimeImmutable $at): Builder
    {
        return $rows->newQuery()->selectRaw("GREATEST({$column}, ?)", [self::of($at)]);
    }
}
