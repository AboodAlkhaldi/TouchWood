<?php

declare(strict_types=1);

namespace Modules\Content\Application\Documents;

/**
 * What a page's, post's or project's form sends (content.md §4.4 W7-W9): a new one (`id` null, in `storeId`) or one
 * that exists, at the `version` the form read. Bodies are the editor's typed marks (§1.2); an address left empty is
 * made from its title; `imagesAr` / `imagesEn` give each `![...](image:N)` of the body its file, ref => media id.
 * A project's client (flags-2026-11.md S4.1): its name per language, its logo (a media id) and its https link. A project's
 * videos (S4.4): each a pasted YouTube link and its titles, `['link' => …, 'title_ar' => …, 'title_en' => …]`, in order;
 * the partner it was made with (`partnerId`, changes-2026-12.md §2.4). A partner's own (§2.2): its kind, logo, country,
 * city, address line and opening hours per language, the map point as pasted, phones, website, Catalog's category ids
 * and the home strip's tick. What a kind does not have is left empty: a page's summary, a post's city. `translated`: an English box still carries
 * Translate's mark; `read`: "I read the translated English." was ticked (§1.3, P14).
 */
final readonly class DocumentInput
{
    /**
     * @param  array<int, string>  $imagesAr
     * @param  array<int, string>  $imagesEn
     * @param  list<string>  $products
     * @param  list<string>  $photos
     * @param  array<array-key, mixed>  $videos
     * @param  list<string>  $phones
     * @param  list<string>  $categories
     */
    public function __construct(
        public ?string $id,
        public ?string $storeId,
        public int $version,
        public ?string $titleAr,
        public ?string $titleEn,
        public ?string $slugAr = null,
        public ?string $slugEn = null,
        public ?string $bodyAr = null,
        public ?string $bodyEn = null,
        public array $imagesAr = [],
        public array $imagesEn = [],
        public ?string $seoTitleAr = null,
        public ?string $seoTitleEn = null,
        public ?string $seoDescriptionAr = null,
        public ?string $seoDescriptionEn = null,
        public ?string $shareAr = null,
        public ?string $shareEn = null,
        public ?string $summaryAr = null,
        public ?string $summaryEn = null,
        public ?string $coverMediaId = null,
        public ?string $coverAltAr = null,
        public ?string $coverAltEn = null,
        public ?string $categoryId = null,
        public ?string $cityAr = null,
        public ?string $cityEn = null,
        public array $products = [],
        public array $photos = [],
        public bool $translated = false,
        public bool $read = false,
        public ?string $clientNameAr = null,
        public ?string $clientNameEn = null,
        public ?string $clientLogoMediaId = null,
        public ?string $clientLink = null,
        public array $videos = [],
        public ?string $partnerId = null,
        public ?string $partnerKind = null,
        public ?string $logoMediaId = null,
        public ?string $countryAr = null,
        public ?string $countryEn = null,
        public ?string $addressAr = null,
        public ?string $addressEn = null,
        public ?string $hoursAr = null,
        public ?string $hoursEn = null,
        public ?string $mapPoint = null,
        public array $phones = [],
        public ?string $website = null,
        public array $categories = [],
        public bool $onStrip = false,
    ) {}
}
