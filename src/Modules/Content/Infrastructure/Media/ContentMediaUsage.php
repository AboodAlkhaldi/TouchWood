<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\Media;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Content\Application\ContentAudit;
use Modules\Content\Application\ContentCache;
use Modules\Content\Application\ContentPermissions;
use Modules\Content\Application\Moments;
use Modules\Content\Domain\ValueObject\RichText;
use Modules\Content\Infrastructure\Eloquent\Rows;
use Modules\Platform\Public\Contracts\MediaUsage;
use Modules\Platform\Public\Contracts\PlatformApi;
use Modules\Platform\Public\Dto\AuditChanges;
use Modules\Platform\Public\Dto\MediaUseDto;
use Shared\Application\ActorContext;
use Shared\Application\ActorType;
use Shared\Application\Authorizer;
use Shared\Application\PermissionScope;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/**
 * Content's files as Platform media (content.md §1.1 rule 10; `[ACCEPTED 2026-11-10]`): **a file in use by something
 * scheduled, live, shown or published blocks its delete; one used by a draft, a hidden section or something ended is
 * detached** - and a body image's block goes with it, so no text is left naming an image that is gone.
 *
 * | Where | Blocks while |
 * |---|---|
 * | a home section's logo | the section is shown |
 * | a banner's artwork, a pop-up's image | it is scheduled and has not ended |
 * | a page's, post's or project's share image, cover, photo or body image, and a project's client logo | it is published |
 * | a partner's logo, share image, photo or body image (changes-2026-12.md §2) | it is published |
 * | a store's SEO defaults' share image (PR 4) | always: the defaults are live once saved |
 * | a theme's artwork (PR 6) | it is scheduled and has not ended in all its stores |
 * | a policy's share image or body image (build 4) | it is published |
 * | an image a policy's published version keeps (build 4) | always: it is the text a customer accepted (F14) |
 *
 * Detaching changes the item, so it takes the item's own permission in the item's store - a policy's in every store it
 * serves - as editing it would, writes a new version (so an open form is told), is audited, and replaces the shop's
 * cached copy.
 */
final readonly class ContentMediaUsage implements MediaUsage
{
    /** @var array<string, array{0: string, 1: string, 2: string}> kind => [items table, permission, subject] */
    private const array DOCUMENTS = [
        'page' => ['content.pages', ContentPermissions::PAGE_MANAGE, 'content.page'],
        'post' => ['content.blog_posts', ContentPermissions::BLOG_MANAGE, 'content.post'],
        'project' => ['content.projects', ContentPermissions::PROJECT_MANAGE, 'content.project'],
        'partner' => ['content.partners', ContentPermissions::PROJECT_MANAGE, 'content.partner'],
    ];

    private const string LIVE = '(is_scheduled AND (ends_at IS NULL OR ends_at > ?)) AS blocks';

    public function __construct(
        private ConnectionInterface $db,
        private Authorizer $authorizer,
        private PlatformApi $platform,
        private ActorContext $actors,
        private ContentCache $cache,
    ) {}

    public function usesOf(string $mediaId): array
    {
        return array_map(
            static fn (array $use): MediaUseDto => new MediaUseDto($use['subject'], $use['id'], $use['blocks']),
            $this->uses(strtolower($mediaId)),
        );
    }

    public function detach(string $mediaId): void
    {
        $mediaId = strtolower($mediaId);
        $uses = $this->uses($mediaId);

        if ($uses === []) {
            return;
        }

        foreach ($uses as $use) {
            foreach ($use['stores'] as $store) {
                $this->authorizer->authorize($use['permission'], PermissionScope::store(StoreId::fromString($store)));
            }
        }

        $actor = $this->actors->current();
        $by = $actor->type === ActorType::Staff ? $actor->id : null;

        foreach ($uses as $use) {
            // SEO defaults' share image always blocks (`uses`), so it is never detached; written out all the same, it
            // has no version to raise, its row being the store's.
            if ($use['subject'] === 'content.seo') {
                $this->db->table('content.seo_defaults')->where('store_id', $use['id'])->update(['share_media_id' => null, 'updated_at' => Rows::at(Moments::now())]);
                $this->platform->recordAudit(ContentAudit::entry('content.seo.image_detached', 'content.seo', $use['id'], $use['store'], AuditChanges::none()->changed('media_id', $mediaId, null)));

                continue;
            }

            match ($use['subject']) {
                'content.home_section' => $this->db->table('content.home_section_media')->where('section_id', $use['id'])->where('media_id', $mediaId)->delete(),
                'content.banner' => $this->db->table('content.banner_images')->where('banner_id', $use['id'])->where('media_id', $mediaId)->delete(),
                'content.popup' => $this->db->table('content.popups')->where('id', $use['id'])->update(['media_id' => null]),
                'content.theme' => $this->db->table('content.theme_part_images')->where('theme_id', $use['id'])->where('media_id', $mediaId)->delete(),
                'content.policy' => $this->detachFromPolicy($use['id'], $mediaId),
                default => $this->detachFromDocument($use['subject'], $use['id'], $mediaId),
            };

            $table = match ($use['subject']) {
                'content.home_section' => 'content.home_sections',
                'content.banner' => 'content.banners',
                'content.popup' => 'content.popups',
                'content.theme' => 'content.themes',
                'content.policy' => 'content.policies',
                default => self::DOCUMENTS[substr($use['subject'], strlen('content.'))][0],
            };

            // A new version: a form opened before the detach is told rather than writing the file back.
            // Who changed it is the person deleting the file; the system's delete (no staff member) leaves the last name.
            $this->db->table($table)->where('id', $use['id'])->increment('version', 1, ['updated_at' => Rows::at(Moments::now()), ...($by === null ? [] : ['updated_by' => $by])]);
            $this->platform->recordAudit(ContentAudit::entry("{$use['subject']}.image_detached", $use['subject'], $use['id'], $use['store'], AuditChanges::none()->changed('media_id', $mediaId, null)));
        }

        $this->cache->invalidate();
    }

    /**
     * Every use of the file, each with its store, its permission and whether it blocks the delete.
     *
     * @return list<array{subject: string, id: string, store: string, stores: list<string>, permission: string, blocks: bool}>
     */
    private function uses(string $mediaId): array
    {
        $now = Rows::at(Moments::now());
        /**
         * @param  list<string>  $columns
         * @param  array<string, string>  $parts  table => owner column
         */
        $document = function (string $kind, string $items, array $columns, array $parts) use ($mediaId): Builder {
            $query = $this->db->table($items)
                ->selectRaw('?::text AS subject', ["content.{$kind}"])
                ->addSelect(['id', 'store_id'])
                ->selectRaw('status = ? AS blocks', ['PUBLISHED'])
                ->where(static function (Builder $named) use ($columns, $mediaId): void {
                    foreach ($columns as $column) {
                        $named->orWhere($column, $mediaId);
                    }
                });

            foreach ($parts as $table => $owner) {
                $query->orWhereIn('id', $this->db->table($table)->select($owner)->where('media_id', $mediaId));
            }

            return $query;
        };

        $sections = $this->db->table('content.home_section_media', 'm')
            ->join('content.home_sections as s', 's.id', '=', 'm.section_id')
            ->distinct()
            ->selectRaw("'content.home_section' AS subject")
            ->addSelect(['s.id', 's.store_id', 's.is_visible as blocks'])
            ->where('m.media_id', $mediaId);
        $banners = $this->db->table('content.banner_images', 'i')
            ->join('content.banners as b', 'b.id', '=', 'i.banner_id')
            ->distinct()
            ->selectRaw("'content.banner' AS subject")
            ->addSelect(['b.id', 'b.store_id'])
            ->selectRaw(self::LIVE, [$now])
            ->where('i.media_id', $mediaId);
        $popups = $this->db->table('content.popups')
            ->selectRaw("'content.popup' AS subject")
            ->addSelect(['id', 'store_id'])
            ->selectRaw(self::LIVE, [$now])
            ->where('media_id', $mediaId);
        // PR 4: a store's SEO defaults are live from the moment they are saved, so their share image always blocks.
        $seo = $this->db->table('content.seo_defaults')
            ->selectRaw("'content.seo' AS subject")
            ->addSelect(['store_id as id', 'store_id'])
            ->selectRaw('true AS blocks')
            ->where('share_media_id', $mediaId);
        // PR 6: a theme's artwork blocks while the theme is scheduled and has not ended in every store; it is filed
        // under its first store, where its reserved job is checked.
        $themes = $this->db->table('content.theme_part_images', 'i')
            ->join('content.themes as t', 't.id', '=', 'i.theme_id')
            ->distinct()
            ->selectRaw("'content.theme' AS subject")
            ->addSelect('t.id')
            ->selectSub($this->db->table('content.theme_stores', 's')->selectRaw('min(s.store_id)')->whereColumn('s.theme_id', 't.id'), 'store_id')
            // count(*) over no store still running is 0: false, as EXISTS would give.
            ->selectSub($this->db->table('content.theme_stores', 's')->selectRaw('t.is_scheduled AND count(*) > 0')->whereColumn('s.theme_id', 't.id')->where('s.ends_at', '>', $now), 'blocks')
            ->where('i.media_id', $mediaId);

        /** @var list<stdClass> $rows */
        $rows = $sections
            ->unionAll($banners)
            ->unionAll($popups)
            ->unionAll($document('page', 'content.pages', ['share_media_ar', 'share_media_en'], ['content.page_images' => 'page_id']))
            ->unionAll($document('post', 'content.blog_posts', ['share_media_ar', 'share_media_en', 'cover_media_id'], ['content.post_images' => 'post_id']))
            ->unionAll($document('project', 'content.projects', ['share_media_ar', 'share_media_en', 'client_logo_media'], ['content.project_images' => 'project_id', 'content.project_photos' => 'project_id']))
            ->unionAll($document('partner', 'content.partners', ['share_media_ar', 'share_media_en', 'logo_media'], ['content.partner_images' => 'partner_id', 'content.partner_photos' => 'partner_id']))
            ->unionAll($seo)
            ->unionAll($themes)
            ->orderBy('subject')->orderBy('id')
            ->get()->all();

        $uses = array_map(static fn (stdClass $row): array => [
            'subject' => (string) $row->subject,
            'id' => (string) $row->id,
            'store' => (string) $row->store_id,
            'stores' => [(string) $row->store_id],
            'permission' => match ((string) $row->subject) {
                'content.home_section' => ContentPermissions::HOMEPAGE_MANAGE,
                'content.banner' => ContentPermissions::BANNER_MANAGE,
                'content.popup' => ContentPermissions::POPUP_MANAGE,
                'content.seo' => ContentPermissions::SEO_MANAGE,
                'content.theme' => ContentPermissions::THEME_MANAGE,
                default => self::DOCUMENTS[substr((string) $row->subject, strlen('content.'))][1],
            },
            'blocks' => (bool) $row->blocks,
        ], $rows);

        return [...$uses, ...$this->policyUses($mediaId)];
    }

    /**
     * A policy's uses of the file (build 4), through the query builder: its share images and body images block while it
     * is published, and an image a version keeps always blocks. Filed under its first store; detached only with the policy's job in
     * every store it serves.
     *
     * @return list<array{subject: string, id: string, store: string, stores: list<string>, permission: string, blocks: bool}>
     */
    private function policyUses(string $mediaId): array
    {
        $blocks = [];

        $named = $this->db->table('content.policies')
            ->where(fn ($query) => $query->where('share_media_ar', $mediaId)->orWhere('share_media_en', $mediaId))
            ->orWhereIn('id', $this->db->table('content.policy_images')->select('policy_id')->where('media_id', $mediaId))
            ->get(['id', 'status']);

        foreach ($named as $row) {
            /** @var stdClass $row */
            $blocks[(string) $row->id] = (string) $row->status === 'PUBLISHED';
        }

        foreach ($this->db->table('content.policy_version_images')->where('media_id', $mediaId)->distinct()->pluck('policy_id') as $id) {
            $blocks[(string) $id] = true;
        }

        ksort($blocks);
        $uses = [];

        foreach ($blocks as $id => $blocking) {
            $stores = array_values(array_map(static fn (mixed $store): string => (string) $store, $this->db->table('content.policy_stores')->where('policy_id', $id)->orderBy('store_id')->pluck('store_id')->all()));

            if ($stores !== []) {
                $uses[] = ['subject' => 'content.policy', 'id' => (string) $id, 'store' => $stores[0], 'stores' => $stores, 'permission' => ContentPermissions::POLICY_MANAGE, 'blocks' => $blocking];
            }
        }

        return $uses;
    }

    /**
     * Takes the file out of a draft policy: its share images, and each body image row with its block. A version's images
     * never come here: they block.
     */
    private function detachFromPolicy(string $id, string $mediaId): void
    {
        foreach (['share_media_ar', 'share_media_en'] as $column) {
            $this->db->table('content.policies')->where('id', $id)->where($column, $mediaId)->update([$column => null]);
        }

        foreach ($this->db->table('content.policy_images')->where('policy_id', $id)->where('media_id', $mediaId)->get(['locale', 'ref']) as $ref) {
            /** @var stdClass $ref */
            $locale = (string) $ref->locale;
            $body = $this->db->table('content.policy_translations')->where('policy_id', $id)->where('locale', $locale)->value('body');

            if ($body !== null) {
                // The image's block goes with it (§1.1 rule 10), and the text is checked again as it is kept.
                $document = RichText::fromJson("body_{$locale}", (string) $body)->toArray();
                $document['blocks'] = array_values(array_filter($document['blocks'], static fn (array $block): bool => ! (($block['type'] ?? null) === 'image' && ($block['ref'] ?? null) === (int) $ref->ref)));
                $this->db->table('content.policy_translations')->where('policy_id', $id)->where('locale', $locale)->update(['body' => RichText::of("body_{$locale}", $document)->toJson()]);
            }

            $this->db->table('content.policy_images')->where('policy_id', $id)->where('locale', $locale)->where('ref', (int) $ref->ref)->delete();
        }
    }

    /** Takes the file out of a draft page, post, project or partner: its share images, cover, photos, and body images with their blocks. */
    private function detachFromDocument(string $subject, string $id, string $mediaId): void
    {
        $kind = substr($subject, strlen('content.'));
        [$items] = self::DOCUMENTS[$kind];
        [$texts, $images, $owner] = match ($kind) {
            'page' => ['content.page_translations', 'content.page_images', 'page_id'],
            'post' => ['content.blog_post_translations', 'content.post_images', 'post_id'],
            'partner' => ['content.partner_translations', 'content.partner_images', 'partner_id'],
            default => ['content.project_translations', 'content.project_images', 'project_id'],
        };

        foreach (['share_media_ar', 'share_media_en', ...($kind === 'post' ? ['cover_media_id'] : []), ...($kind === 'project' ? ['client_logo_media'] : []), ...($kind === 'partner' ? ['logo_media'] : [])] as $column) {
            $this->db->table($items)->where('id', $id)->where($column, $mediaId)->update([$column => null]);
        }

        if ($kind === 'project' || $kind === 'partner') {
            $table = "content.{$kind}_photos";
            $photos = array_map(static fn (stdClass $row): string => (string) $row->media_id, $this->db->table($table)->where($owner, $id)->orderBy('position')->get(['media_id'])->all());
            $this->db->table($table)->where($owner, $id)->delete();

            foreach (array_values(array_filter($photos, static fn (string $photo): bool => $photo !== $mediaId)) as $position => $photo) {
                $this->db->table($table)->insert([$owner => $id, 'position' => $position, 'media_id' => $photo]);
            }
        }

        /** @var list<stdClass> $refs */
        $refs = $this->db->table($images)->where($owner, $id)->where('media_id', $mediaId)->get(['locale', 'ref'])->all();

        foreach ($refs as $ref) {
            $locale = (string) $ref->locale;
            $row = $this->db->table($texts)->where($owner, $id)->where('locale', $locale)->first(['body']);

            if ($row instanceof stdClass) {
                // The image's block goes with it (§1.1 rule 10), and the text is checked again as it is kept.
                $document = RichText::fromJson("body_{$locale}", (string) $row->body)->toArray();
                $document['blocks'] = array_values(array_filter($document['blocks'], static fn (array $block): bool => ! (($block['type'] ?? null) === 'image' && ($block['ref'] ?? null) === (int) $ref->ref)));
                $this->db->table($texts)->where($owner, $id)->where('locale', $locale)->update(['body' => RichText::of("body_{$locale}", $document)->toJson()]);
            }

            $this->db->table($images)->where($owner, $id)->where('locale', $locale)->where('ref', (int) $ref->ref)->delete();
        }
    }
}
