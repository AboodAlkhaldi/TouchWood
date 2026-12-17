<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\ListCarts;

/** One store's customers' carts, a page at a time: `after` is the last page's `next`. */
final readonly class ListCarts
{
    public function __construct(
        public string $storeId,
        public ?string $after = null,
    ) {}
}
