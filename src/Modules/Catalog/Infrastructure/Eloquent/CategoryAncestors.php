<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Eloquent;

/**
 * A category's way up, walked over the tree read whole in one query: the tree is a few hundred rows.
 */
final class CategoryAncestors
{
    /**
     * @param  array<string, string|null>  $parents  each category's parent, by id
     * @param  int  $steps  how far above the category the walk may go
     * @return list<string> from the top down to the category itself; none for a category not in the tree
     */
    public static function of(array $parents, string $categoryId, int $steps = PHP_INT_MAX): array
    {
        if (! array_key_exists($categoryId, $parents)) {
            return [];
        }

        $up = [$categoryId];
        $seen = [$categoryId => true];
        $id = $parents[$categoryId];

        // The seen check only guards a broken row from being followed for ever; the tree has no loop.
        while ($id !== null && count($up) <= $steps && array_key_exists($id, $parents) && ! isset($seen[$id])) {
            $up[] = $id;
            $seen[$id] = true;
            $id = $parents[$id];
        }

        return array_reverse($up);
    }
}
