<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Staff;

/** A page of one store's carts, the last change first; `next` the cart id Show More goes on after. */
final readonly class StaffCartsPage
{
    /**
     * @param  list<StaffCartRow>  $carts
     */
    public function __construct(
        public array $carts,
        public ?string $next,
    ) {}
}
