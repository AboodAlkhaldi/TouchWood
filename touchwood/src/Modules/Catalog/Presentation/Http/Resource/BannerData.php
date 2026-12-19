<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A category's banner, or a store's default one, on the categories screen (changes-2026-12.md §5): the tick, each file's media
 * id and thumbnail, and the line under the slogan - a category's, not the store's.
 */
#[TypeScript]
final class BannerData extends Data
{
    public function __construct(
        public bool $hasWords,
        public ?string $photoMediaId,
        public ?string $photo,
        public ?string $artArMediaId,
        public ?string $artAr,
        public ?string $artEnMediaId,
        public ?string $artEn,
        public ?string $lineAr = null,
        public ?string $lineEn = null,
    ) {}
}
