<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;

/**
 * The categories below one, at any depth, walked from the whole tree in one query: the tree is a few
 * hundred rows, which the panel's screens read whole anyway.
 */
final readonly class CategoryBranch
{
    /**
     * @return list<string> sorted
     */
    public static function below(ConnectionInterface $db, string $categoryId): array
    {
        $children = [];

        foreach ($db->table('catalog.categories')->whereNotNull('parent_id')->useWritePdo()->get(['id', 'parent_id']) as $row) {
            $children[(string) $row->parent_id][] = (string) $row->id;
        }

        $below = [];
        $next = $children[$categoryId] ?? [];

        while ($next !== []) {
            $id = array_pop($next);

            if (! isset($below[$id]) && $id !== $categoryId) {
                $below[$id] = true;
                array_push($next, ...($children[$id] ?? []));
            }
        }

        $ids = array_map('strval', array_keys($below));
        sort($ids, SORT_STRING);

        return $ids;
    }
}
