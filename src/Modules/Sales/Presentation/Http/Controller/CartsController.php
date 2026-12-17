<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Controller;

use App\Http\Page;
use Illuminate\Http\Request;
use Inertia\Response;
use Modules\Sales\Application\Query\ListCarts\ListCartsHandler;
use Modules\Sales\Presentation\Http\Resource\StaffCartPages;

/*
| Sales's Carts screen in the admin panel (changes-2026-12.md §4.2): one store's customers' carts, read only.
|
| Who may open it is Sales's answer, never the routing's: `ListCarts` asks for `sales.cart.view` in the store.
*/
final readonly class CartsController
{
    /** @var list<string> */
    private const array WORDS = ['sales::admin_carts', 'sales::errors', 'admin'];

    public function __construct(
        private Page $page,
        private StaffCartPages $pages,
    ) {}

    public function index(Request $request, ListCartsHandler $list): Response
    {
        return $this->page->render('Sales/Admin/Carts/Index', $this->pages->list(self::query($request, 'store'), self::query($request, 'after'), $list)->toArray(), self::WORDS);
    }

    private static function query(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
