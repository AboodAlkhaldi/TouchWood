<?php

declare(strict_types=1);

namespace Modules\Content\Application\Command\FillHomeSection;

use Illuminate\Database\ConnectionInterface;
use Modules\Content\Application\ContentAccess;
use Modules\Content\Application\ContentAudit;
use Modules\Content\Application\ContentCache;
use Modules\Content\Application\ContentPermissions;
use Modules\Content\Application\EditCheck;
use Modules\Content\Application\Moments;
use Modules\Content\Application\TranslationMarks;
use Modules\Content\Domain\Exception\ContentError;
use Modules\Content\Domain\Exception\ContentNotFound;
use Modules\Content\Domain\Model\HomeSection;
use Modules\Content\Domain\Repository\HomeSections;
use Modules\Content\Domain\Repository\UnreadTranslations;
use Modules\Content\Domain\Service\HomeSectionSettings;
use Modules\Platform\Public\Contracts\PlatformApi;
use Shared\Application\Unauthorized;

/**
 * Saves what staff fill in a home section (content.md §1.4), held to its type's rules (`HomeSectionSettings`):
 * Arabic wherever anything is typed; **a section shown must keep its English and its minimum**, so English blanked
 * on it is refused (§1.1 rule 2). Refused over a newer version (§1.1 rule 12). The logos band keeps its heading only:
 * its logos are the store's partners ticked for the strip (changes-2026-12.md §2.4).
 */
final readonly class FillHomeSectionHandler
{
    public const string PERMISSION = ContentPermissions::HOMEPAGE_MANAGE;

    public function __construct(
        private ContentAccess $access,
        private HomeSections $sections,
        private EditCheck $check,
        private ConnectionInterface $db,
        private PlatformApi $platform,
        private ContentCache $cache,
        private TranslationMarks $marks,
    ) {}

    /**
     * @throws ContentError|Unauthorized
     */
    public function handle(FillHomeSection $command): void
    {
        $this->access->holds(self::PERMISSION);
        $found = $this->sections->find($command->sectionId);
        $store = $this->access->authorize(self::PERMISSION, $found?->storeId, item: true);
        $staffId = $this->access->staffId();

        $type = $found->type ?? throw new ContentNotFound;
        $settings = HomeSectionSettings::read($type, $command->settings);

        $this->db->transaction(function () use ($store, $command, $staffId, $settings): void {
            $section = $this->sections->lock($command->sectionId) ?? throw new ContentNotFound;
            $this->check->version($command->version, $section->version, $section->updatedBy, $section->updatedAt, $store);

            if ($section->isVisible) {
                HomeSectionSettings::requireShowable($section->type, $settings);
            }

            $this->marks->saved(UnreadTranslations::HOME_SECTION, $section->id, $store->id, $command->translated, $command->read, $section->isVisible);
            $this->sections->update(new HomeSection($section->id, $section->storeId, $section->type, $section->position, $section->isVisible, $settings, $section->version + 1, $staffId, Moments::now()));

            // Every box a short field, by value, from and to (§1.1 rule 13): `title.ar`, `promises.0.title.en`.
            $changes = ContentAudit::diff(ContentAudit::flatten($section->settings), ContentAudit::flatten($settings));

            $this->platform->recordAudit(ContentAudit::entry('content.home_section.filled', 'content.home_section', $section->id, $store->id, $changes));
            $this->cache->invalidate();
        }, 3);
    }
}
