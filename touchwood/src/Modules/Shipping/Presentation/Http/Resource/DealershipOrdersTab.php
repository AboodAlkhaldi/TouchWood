<?php

declare(strict_types=1);

namespace Modules\Shipping\Presentation\Http\Resource;

use Modules\Content\Public\Contracts\PartnerPageTab;
use Modules\Content\Public\Dto\PartnerPageTabDto;
use Modules\Platform\Public\Contracts\StoreChoices;
use Shared\Domain\ValueObject\StoreId;

/**
 * A dealership's "Orders" tab on its Content page (changes-2026-12.md §2.5, P8): a link to its Orders page here, offered to
 * whoever manages the carriers in its store (P9): the tab shows the dealership's emails and staff-only notes. The page asks again.
 */
final readonly class DealershipOrdersTab implements PartnerPageTab
{
    public function __construct(
        private StoreChoices $choices,
    ) {}

    public function tabFor(string $partnerId, StoreId $store): ?PartnerPageTabDto
    {
        foreach ($this->choices->forJobs(...DealershipPages::ORDERS_JOBS) as $each) {
            if ($each->id === $store->value) {
                return new PartnerPageTabDto(__('shipping::admin_dealerships.tabs.orders'), route('shipping.admin.dealerships.show', ['partner' => strtolower($partnerId), 'store' => $each->code], false));
            }
        }

        return null;
    }
}
