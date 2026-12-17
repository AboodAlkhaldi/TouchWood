<?php

declare(strict_types=1);

namespace Modules\Catalog\Application\Lists;

/**
 * A banner as a form sent it (changes-2026-12.md §5): the tick "This image has words on it", the photo, or the two
 * artworks, and - a category's only - its line under the slogan. Sent whole; none of these set is no banner.
 */
final readonly class BannerFields
{
    public function __construct(
        public bool $hasWords = false,
        public ?string $photoMediaId = null,
        public ?string $artArMediaId = null,
        public ?string $artEnMediaId = null,
        public ?string $lineAr = null,
        public ?string $lineEn = null,
    ) {}
}
