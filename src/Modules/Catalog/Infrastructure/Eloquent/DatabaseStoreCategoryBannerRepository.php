<?php

declare(strict_types=1);

namespace Modules\Catalog\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Modules\Catalog\Domain\Repository\StoreCategoryBannerRepository;
use Modules\Catalog\Domain\ValueObject\CategoryBanner;
use Shared\Infrastructure\Persistence\Ulids;
use stdClass;

/**
 * `catalog.store_category_banners` (changes-2026-12.md §5): a store's default banner, one complete form a row.
 */
final readonly class DatabaseStoreCategoryBannerRepository implements StoreCategoryBannerRepository
{
    private const string TABLE = 'catalog.store_category_banners';

    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function in(string $storeId): ?CategoryBanner
    {
        if (! Ulids::valid($storeId)) {
            return null;
        }

        $row = $this->db->table(self::TABLE)->where('store_id', strtolower($storeId))->first();

        return $row instanceof stdClass
            ? CategoryBanner::reconstitute((bool) $row->banner_has_words, $row->banner_photo_media_id === null ? null : (string) $row->banner_photo_media_id, $row->banner_art_ar_media_id === null ? null : (string) $row->banner_art_ar_media_id, $row->banner_art_en_media_id === null ? null : (string) $row->banner_art_en_media_id)
            : null;
    }

    public function set(string $storeId, ?CategoryBanner $banner): void
    {
        $id = strtolower($storeId);

        if ($banner === null) {
            $this->db->table(self::TABLE)->where('store_id', $id)->delete();

            return;
        }

        $now = CarbonImmutable::now();
        $this->db->table(self::TABLE)->upsert(
            [[
                'store_id' => $id,
                'banner_photo_media_id' => $banner->photoMediaId,
                'banner_has_words' => $banner->hasWords,
                'banner_art_ar_media_id' => $banner->artArMediaId,
                'banner_art_en_media_id' => $banner->artEnMediaId,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['store_id'],
            ['banner_photo_media_id', 'banner_has_words', 'banner_art_ar_media_id', 'banner_art_en_media_id', 'updated_at'],
        );
    }

    public function storesWith(string $mediaId): array
    {
        $id = strtolower($mediaId);

        return array_values(array_map('strval', $this->db->table(self::TABLE)->where(static fn ($query) => $query
            ->where('banner_photo_media_id', $id)->orWhere('banner_art_ar_media_id', $id)->orWhere('banner_art_en_media_id', $id))->orderBy('store_id')->pluck('store_id')->all()));
    }
}
