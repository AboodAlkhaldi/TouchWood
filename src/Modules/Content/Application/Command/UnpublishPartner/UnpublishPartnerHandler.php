<?php

declare(strict_types=1);

namespace Modules\Content\Application\Command\UnpublishPartner;

use Modules\Content\Application\ContentAccess;
use Modules\Content\Application\ContentPermissions;
use Modules\Content\Application\Documents\DocumentWriter;
use Modules\Content\Domain\Exception\ContentError;
use Modules\Content\Domain\Model\DocumentKind;
use Modules\Content\Domain\Repository\Documents;
use Shared\Application\Unauthorized;

/** Unpublishes a partner (content.md §1.13b, §4.1): a draft again; Content's own links to it are listed first by the screen (`ContentLinksTo`). */
final readonly class UnpublishPartnerHandler
{
    public const string PERMISSION = ContentPermissions::PROJECT_MANAGE;

    public function __construct(
        private ContentAccess $access,
        private Documents $documents,
        private DocumentWriter $writer,
    ) {}

    /**
     * @throws ContentError|Unauthorized
     */
    public function handle(UnpublishPartner $command): void
    {
        $this->access->holds(self::PERMISSION);
        $store = $this->access->authorize(self::PERMISSION, $this->documents->find(DocumentKind::Partner, $command->id)?->storeId, item: true);
        $this->writer->unpublish(DocumentKind::Partner, $command->id, $command->version, $store, $this->access->staffId());
    }
}
