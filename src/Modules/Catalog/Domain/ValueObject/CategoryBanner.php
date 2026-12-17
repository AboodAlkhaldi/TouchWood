<?php

declare(strict_types=1);

namespace Modules\Catalog\Domain\ValueObject;

use Modules\Catalog\Domain\Exception\InvalidCatalogAttribute;

/**
 * A banner on top of a category's shop page (changes-2026-12.md §5, catalog.md amendment 50), in one of two forms,
 * never both:
 *
 * - **a photo** - the site writes the slogan and the category's line over it;
 * - **finished artwork, one per language** ("This image has words on it") - the site writes nothing.
 *
 * Holds media ids only (public images, checked by the handler); "no banner" is no object at all.
 */
final readonly class CategoryBanner
{
    /** The longest a category's line under the slogan may be, each language. */
    public const int LINE_MAX = 120;

    private function __construct(
        public bool $hasWords,
        public ?string $photoMediaId,
        public ?string $artArMediaId,
        public ?string $artEnMediaId,
    ) {}

    public static function photo(string $photoMediaId): self
    {
        return new self(false, $photoMediaId, null, null);
    }

    public static function artwork(string $artArMediaId, string $artEnMediaId): self
    {
        return new self(true, null, $artArMediaId, $artEnMediaId);
    }

    /**
     * What a form sent: the form its tick chooses is kept, the other form's files are dropped - switching the tick
     * is how a banner changes form. Nothing of the chosen form is no banner, except a ticked one missing only one
     * language's artwork, which is refused.
     *
     * @throws InvalidCatalogAttribute
     */
    public static function of(bool $hasWords, ?string $photo, ?string $artAr, ?string $artEn): ?self
    {
        if (! $hasWords) {
            return $photo === null ? null : self::photo($photo);
        }

        return match (true) {
            // Ticked with no artwork is refused, never read as "no banner": the photo it replaces would be lost unseen.
            $artAr === null => throw new InvalidCatalogAttribute('banner_art_ar_media_id', 'required'),
            $artEn === null => throw new InvalidCatalogAttribute('banner_art_en_media_id', 'required'),
            default => self::artwork($artAr, $artEn),
        };
    }

    /**
     * A row's columns as they were kept (no checks): none when none is held.
     */
    public static function reconstitute(bool $hasWords, ?string $photo, ?string $artAr, ?string $artEn): ?self
    {
        return $photo === null && $artAr === null && $artEn === null ? null : new self($hasWords, $photo, $artAr, $artEn);
    }

    /** @return list<string> every file the banner shows */
    public function mediaIds(): array
    {
        return array_values(array_filter([$this->photoMediaId, $this->artArMediaId, $this->artEnMediaId], static fn (?string $id): bool => $id !== null));
    }
}
