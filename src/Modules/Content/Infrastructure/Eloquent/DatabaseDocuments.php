<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Content\Domain\Model\Document;
use Modules\Content\Domain\Model\DocumentKind;
use Modules\Content\Domain\Model\DocumentText;
use Modules\Content\Domain\Model\PartnerFacts;
use Modules\Content\Domain\Model\PartnerKind;
use Modules\Content\Domain\Model\ProjectVideo;
use Modules\Content\Domain\Model\Publication;
use Modules\Content\Domain\Repository\Documents;
use Modules\Content\Domain\ValueObject\MapPoint;
use Modules\Content\Domain\ValueObject\RichText;
use stdClass;

/**
 * `Documents` in SQL (content.md §5): a page, post or project with its translations, body images, products and
 * photos, read and written whole. A row no document names is removed on save (§5), since every save rewrites them.
 */
final readonly class DatabaseDocuments implements Documents
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function find(DocumentKind $kind, string $id): ?Document
    {
        return $this->read($kind, $id, false);
    }

    public function lock(DocumentKind $kind, string $id): ?Document
    {
        return $this->read($kind, $id, true);
    }

    public function add(Document $document, ?string $by): void
    {
        ForeignKeyRefusals::guard(function () use ($document, $by): void {
            $tables = DocumentTables::of($document->kind);
            $this->db->table($tables->items)->insert([
                'id' => $document->id,
                'store_id' => $document->storeId,
                'created_by' => $by,
                'created_at' => Rows::at($document->updatedAt),
                ...self::written($document),
                // A new partner goes last in its store's strip order (changes-2026-12.md §2.4).
                ...($document->kind === DocumentKind::Partner ? ['strip_position' => (int) $this->db->table('content.partners')->where('store_id', $document->storeId)->max('strip_position') + 1] : []),
            ]);
            $this->writeParts($document);
        });
    }

    public function update(Document $document): void
    {
        ForeignKeyRefusals::guard(function () use ($document): void {
            $tables = DocumentTables::of($document->kind);
            $this->db->table($tables->items)->where('id', $document->id)->update(self::written($document));
            $this->writeParts($document);
        });
    }

    public function updateRow(Document $document): void
    {
        $this->db->table(DocumentTables::of($document->kind)->items)->where('id', $document->id)->update(self::written($document));
    }

    public function delete(DocumentKind $kind, string $id): void
    {
        $this->db->table(DocumentTables::of($kind)->items)->where('id', strtolower($id))->delete();
    }

    public function postsInCategory(string $categoryId): int
    {
        return $this->db->table('content.blog_posts')->where('category_id', strtolower($categoryId))->count();
    }

    public function partnerOrder(string $storeId): array
    {
        return array_values(array_map(static fn (mixed $id): string => strtolower((string) $id), $this->db->table('content.partners')->where('store_id', strtolower($storeId))->orderBy('strip_position')->orderBy('id')->pluck('id')->all()));
    }

    public function partnersOnStrip(string $storeId, ?string $exceptId): int
    {
        return $this->db->table('content.partners')->where('store_id', strtolower($storeId))->where('on_strip', true)
            ->when($exceptId !== null, static fn (Builder $others) => $others->where('id', '<>', strtolower((string) $exceptId)))->count();
    }

    public function orderPartners(array $partnerIds): void
    {
        foreach ($partnerIds as $position => $id) {
            $this->db->table('content.partners')->where('id', strtolower($id))->update(['strip_position' => $position]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function written(Document $document): array
    {
        $written = [
            'status' => $document->status->value,
            'published_at' => Rows::at($document->publishedAt),
            'share_media_ar' => $document->shareAr,
            'share_media_en' => $document->shareEn,
            'version' => $document->version,
            'updated_by' => $document->updatedBy,
            'updated_at' => Rows::at($document->updatedAt),
        ];

        if ($document->kind === DocumentKind::Post) {
            $written['category_id'] = $document->categoryId;
            $written['cover_media_id'] = $document->coverMediaId;
        }

        if ($document->kind === DocumentKind::Project) {
            $written['client_logo_media'] = $document->clientLogoMediaId;
            $written['client_link'] = $document->clientLink;
            $written['partner_id'] = $document->partnerId;
        }

        if ($document->partner !== null) {
            $written['kind'] = $document->partner->kind->value;
            $written['logo_media'] = $document->partner->logoMediaId;
            $written['latitude'] = $document->partner->point?->latitude;
            $written['longitude'] = $document->partner->point?->longitude;
            $written['phones'] = json_encode($document->partner->phones, JSON_THROW_ON_ERROR);
            $written['website'] = $document->partner->website;
            $written['on_strip'] = $document->partner->onStrip;
        }

        return $written;
    }

    private function writeParts(Document $document): void
    {
        $tables = DocumentTables::of($document->kind);
        $owner = [$tables->owner => $document->id];

        // Images and translations first out, so an address another language held a moment ago is free.
        $this->db->table($tables->images)->where($owner)->delete();
        $this->db->table($tables->texts)->where($owner)->delete();

        foreach ($document->texts as $locale => $text) {
            $row = [
                ...$owner,
                'locale' => $locale,
                'store_id' => $document->storeId,
                'title' => $text->title,
                'slug' => $text->slug,
                'body' => $text->body->toJson(),
                'seo_title' => $text->seoTitle,
                'seo_description' => $text->seoDescription,
            ];

            if ($document->kind === DocumentKind::Post) {
                $row['summary'] = $text->summary;
                $row['cover_alt'] = $text->coverAlt;
            }

            if ($document->kind === DocumentKind::Project) {
                $row['city'] = $text->city;
                $row['client_name'] = $text->clientName;
            }

            if ($document->kind === DocumentKind::Partner) {
                $row['city'] = $text->city;
                $row['country'] = $text->country;
                $row['address'] = $text->address;
                $row['hours'] = $text->hours;
            }

            $this->db->table($tables->texts)->insert($row);

            foreach ($text->images as $ref => $image) {
                $this->db->table($tables->images)->insert([...$owner, 'locale' => $locale, 'ref' => $ref, 'media_id' => $image['media'], 'alt' => $image['alt']]);
            }
        }

        if ($tables->products !== null) {
            $this->db->table($tables->products)->where($owner)->delete();

            foreach ($document->products as $position => $product) {
                $this->db->table($tables->products)->insert([...$owner, 'product_id' => $product, 'position' => $position]);
            }
        }

        if ($tables->photos !== null) {
            $this->db->table($tables->photos)->where($owner)->delete();

            foreach ($document->photos as $position => $photo) {
                $this->db->table($tables->photos)->insert([...$owner, 'position' => $position, 'media_id' => $photo]);
            }
        }

        // A project's videos (flags-2026-11.md S4.4), rewritten whole as its photos are.
        if ($document->kind === DocumentKind::Project) {
            $this->db->table('content.project_videos')->where($owner)->delete();
            $rows = array_map(static fn (ProjectVideo $video, int $position): array => [...$owner, 'position' => $position, 'video_id' => $video->videoId, 'title_ar' => $video->titleAr, 'title_en' => $video->titleEn], $document->videos, array_keys($document->videos));

            if ($rows !== []) {
                $this->db->table('content.project_videos')->insert($rows);
            }
        }

        // A partner's categories (changes-2026-12.md §2.2), rewritten whole as its photos are.
        if ($document->partner !== null) {
            $this->db->table('content.partner_categories')->where($owner)->delete();
            $rows = array_map(static fn (string $category, int $position): array => [...$owner, 'category_id' => $category, 'position' => $position], $document->partner->categories, array_keys($document->partner->categories));

            if ($rows !== []) {
                $this->db->table('content.partner_categories')->insert($rows);
            }
        }
    }

    private function read(DocumentKind $kind, string $id, bool $lock): ?Document
    {
        $tables = DocumentTables::of($kind);
        $id = strtolower($id);
        $row = $this->db->table($tables->items)->where('id', $id)->when($lock, static fn (Builder $item) => $item->lockForUpdate())->first();

        if (! $row instanceof stdClass) {
            return null;
        }

        $images = [];

        foreach ($this->db->table($tables->images)->where($tables->owner, $id)->orderBy('locale')->orderBy('ref')->get(['locale', 'ref', 'media_id', 'alt']) as $image) {
            /** @var stdClass $image */
            $images[(string) $image->locale][(int) $image->ref] = ['media' => (string) $image->media_id, 'alt' => (string) $image->alt];
        }

        $texts = [];

        foreach ($this->db->table($tables->texts)->where($tables->owner, $id)->orderBy('locale')->get() as $text) {
            /** @var stdClass $text */
            $locale = (string) $text->locale;
            $texts[$locale] = new DocumentText(
                (string) $text->title,
                (string) $text->slug,
                RichText::fromJson("body_{$locale}", (string) $text->body),
                Rows::text($text->seo_title),
                Rows::text($text->seo_description),
                Rows::text($text->summary ?? null),
                Rows::text($text->cover_alt ?? null),
                Rows::text($text->city ?? null),
                $images[$locale] ?? [],
                Rows::text($text->client_name ?? null),
                Rows::text($text->country ?? null),
                Rows::text($text->address ?? null),
                Rows::text($text->hours ?? null),
            );
        }

        $products = $tables->products === null ? [] : array_map(
            static fn (stdClass $product): string => (string) $product->product_id,
            $this->db->table($tables->products)->where($tables->owner, $id)->orderBy('position')->get(['product_id'])->all(),
        );
        $photos = [];
        $videos = [];

        $categories = [];

        if ($tables->photos !== null) {
            // A project's photos and its videos (flags-2026-11.md S4.4) in one read, so its form asks no more than before; a
            // partner's photos and its categories the same way (changes-2026-12.md §2.2).
            $videoRows = $kind === DocumentKind::Partner
                ? $this->db->table('content.partner_categories')->where('partner_id', $id)->select(['position', 'category_id as id'])->selectRaw("NULL as title_ar, NULL as title_en, 'category' as what")
                : $this->db->table('content.project_videos')->where('project_id', $id)->select(['position', 'video_id as id', 'title_ar', 'title_en'])->selectRaw("'video' as what");
            $parts = $this->db->table($tables->photos)->where($tables->owner, $id)->select(['position', 'media_id as id'])->selectRaw("NULL as title_ar, NULL as title_en, 'photo' as what")
                ->unionAll($videoRows)->orderBy('what')->orderBy('position')->get();

            foreach ($parts as $part) {
                /** @var stdClass $part */
                if ($part->what === 'photo') {
                    $photos[] = (string) $part->id;
                } elseif ($part->what === 'category') {
                    $categories[] = strtolower((string) $part->id);
                } else {
                    $videos[] = new ProjectVideo((string) $part->id, Rows::text($part->title_ar), Rows::text($part->title_en));
                }
            }
        }

        return new Document(
            $id,
            $kind,
            (string) $row->store_id,
            Publication::from((string) $row->status),
            Rows::moment($row->published_at),
            Rows::text($row->share_media_ar),
            Rows::text($row->share_media_en),
            Rows::text($row->category_id ?? null),
            Rows::text($row->cover_media_id ?? null),
            $texts,
            array_values($products),
            $photos,
            (int) $row->version,
            Rows::text($row->updated_by),
            Rows::moment($row->updated_at),
            Rows::text($row->client_logo_media ?? null),
            Rows::text($row->client_link ?? null),
            $videos,
            $kind === DocumentKind::Partner ? self::partner($row, $categories) : null,
            Rows::text($row->partner_id ?? null),
        );
    }

    /**
     * @param  list<string>  $categories
     */
    private static function partner(stdClass $row, array $categories): PartnerFacts
    {
        $phones = json_decode((string) $row->phones, true);

        return new PartnerFacts(
            PartnerKind::from((string) $row->kind),
            Rows::text($row->logo_media),
            $row->latitude === null || $row->longitude === null ? null : MapPoint::of('map_point', (string) $row->latitude, (string) $row->longitude),
            array_values(array_filter(is_array($phones) ? $phones : [], is_string(...))),
            Rows::text($row->website),
            $categories,
            (bool) $row->on_strip,
        );
    }
}
