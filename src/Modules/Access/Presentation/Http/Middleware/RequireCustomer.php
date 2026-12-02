<?php

declare(strict_types=1);

namespace Modules\Access\Presentation\Http\Middleware;

use App\Http\StorefrontArea;
use Closure;
use Illuminate\Http\Request;
use Modules\Access\Application\StaffView\StaffViews;
use Shared\Application\ActorContext;
use Shared\Application\ActorType;
use Symfony\Component\HttpFoundation\Response;

/**
 * What only a signed-in customer may reach. A guest goes to the shop's sign-in page, which brings them back to the page
 * they asked for once signed in (Laravel's intended address, which sign-in and sign-up follow; access.md amendment 102).
 * A staff member viewing the shop, who reads it as a guest, goes to the store's home page as before: the customer's
 * sign-in is not theirs. Anyone else not a customer, too.
 */
final readonly class RequireCustomer
{
    public const string ALIAS = StorefrontArea::SIGNED_IN;

    public function __construct(
        private ActorContext $actors,
        private StaffViews $staffViews,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $type = $this->actors->current()->type;

        if ($type === ActorType::Guest && $this->staffViews->current() === null) {
            return redirect()->guest(route('storefront.sign-in'));
        }

        if ($type !== ActorType::Customer) {
            return redirect()->route('storefront.home');
        }

        return $next($request);
    }
}
