<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Controller;

use App\Http\Page;
use Illuminate\Http\Request;
use Inertia\Response;
use Modules\Sales\Presentation\Http\Resource\DealershipsReportPages;

/*
| The Dealerships report (changes-2026-12.md §3.8 #2, owner 2026-12-17, R4-2 (c)): every dealership of a store side by side
| over the days chosen - in the address, `?store=eg&from=2026-12-01&to=2026-12-17`. Who may open it is the pages' answer.
*/
final readonly class DealershipsReportController
{
    /** @var list<string> */
    private const array WORDS = ['sales::admin_dealerships_report', 'admin'];

    public function __construct(
        private Page $page,
        private DealershipsReportPages $pages,
    ) {}

    public function index(Request $request): Response
    {
        return $this->page->render('Sales/Admin/DealershipsReport', $this->pages->report(self::query($request, 'store'), self::query($request, 'from'), self::query($request, 'to'))->toArray(), self::WORDS);
    }

    private static function query(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
