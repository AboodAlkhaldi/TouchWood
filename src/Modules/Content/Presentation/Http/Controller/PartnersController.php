<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Controller;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Modules\Content\Application\Command\OrderPartners\OrderPartners;
use Modules\Content\Application\Command\OrderPartners\OrderPartnersHandler;
use Modules\Content\Application\ContentPermissions;
use Modules\Content\Application\Query\Documents\DocumentsHandler;
use Modules\Content\Domain\Model\Publication;
use Modules\Content\Domain\Service\HomeSectionSettings;
use Modules\Content\Presentation\Http\Resource\PartnerRowData;
use Modules\Content\Presentation\Http\Resource\PartnersPageData;
use Shared\Domain\Error\DomainError;

/*
| Content › Partners (changes-2026-12.md §2.5; content.md §1.13b): the store's partners in the home strip's order - logo,
| name, kind, country, state and the strip's tick - dragged into a new order here. A partner's own page (New and each
| one's, its Save, Publish, Unpublish and Delete) is DocumentsController's, as every published item's. Under the
| projects' permission in the store (P9).
*/
final readonly class PartnersController
{
    public function __construct(
        private ContentScreens $screens,
    ) {}

    public function index(Request $request, DocumentsHandler $documents): Response
    {
        $store = $this->screens->store($request, ContentPermissions::PROJECT_MANAGE);
        $rows = $documents->partners($store->id);
        $images = $this->screens->images(array_map(static fn (array $row): ?string => $row['logoMediaId'], $rows));

        return $this->screens->render('Content/Admin/Partners/Index', (new PartnersPageData(
            $this->screens->stores(ContentPermissions::PROJECT_MANAGE),
            $store->code,
            strtolower($store->id),
            array_map(static fn (array $row): PartnerRowData => PartnerRowData::fromRow($row, $images), $rows),
            count(array_filter($rows, static fn (array $row): bool => $row['onStrip'] && $row['status'] === Publication::Published->value)),
            HomeSectionSettings::MIN_LOGOS,
        ))->toArray(), ['content::admin_documents', 'catalog::admin', 'content::admin_partners']);
    }

    public function order(Request $request, OrderPartnersHandler $order): RedirectResponse
    {
        try {
            $order->handle(new OrderPartners(Inputs::text($request, 'store'), Inputs::texts($request, 'ids')));
        } catch (DomainError $error) {
            return Refusals::back($request, $error, []);
        }

        return back();
    }
}
