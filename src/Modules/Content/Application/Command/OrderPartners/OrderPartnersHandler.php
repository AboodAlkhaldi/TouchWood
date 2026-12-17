<?php

declare(strict_types=1);

namespace Modules\Content\Application\Command\OrderPartners;

use Illuminate\Database\ConnectionInterface;
use Modules\Content\Application\ContentAccess;
use Modules\Content\Application\ContentAudit;
use Modules\Content\Application\ContentCache;
use Modules\Content\Application\ContentPermissions;
use Modules\Content\Application\Ordering;
use Modules\Content\Domain\Exception\ContentError;
use Modules\Content\Domain\Repository\ContentLocks;
use Modules\Content\Domain\Repository\Documents;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Dto\AuditChanges;
use Shared\Application\Unauthorized;

/**
 * Puts the store's partners in the order dragged (changes-2026-12.md §2.4, owner Q15 (a)): the home strip shows the
 * published ones ticked for it in this order. The whole order, each partner once (`Ordering`); last save wins, as
 * every short list (content.md §1.1 rule 12). Under the projects' permission (P9).
 */
final readonly class OrderPartnersHandler
{
    public const string PERMISSION = ContentPermissions::PROJECT_MANAGE;

    public function __construct(
        private ContentAccess $access,
        private Documents $documents,
        private ContentLocks $locks,
        private ConnectionInterface $db,
        private PlatformApi $platform,
        private ContentCache $cache,
    ) {}

    /**
     * @throws ContentError|Unauthorized
     */
    public function handle(OrderPartners $command): void
    {
        $store = $this->access->authorize(self::PERMISSION, $command->storeId);

        $this->db->transaction(function () use ($command, $store): void {
            $this->locks->lock($store->id, ContentLocks::PARTNERS);
            $present = $this->documents->partnerOrder($store->id);
            $ids = Ordering::of('partners', $command->partnerIds, $present);

            if ($ids === $present) {
                return;
            }

            $this->documents->orderPartners($ids);
            $this->platform->recordAudit(ContentAudit::entry('content.partners.ordered', 'content.partners', $store->id, $store->id, AuditChanges::none()->changed('order', implode(',', $present), implode(',', $ids))));
            $this->cache->invalidate();
        }, 3);
    }
}
