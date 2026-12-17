<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The banner on top of a category's page (changes-2026-12.md §5), in the page's language: a photo the page writes its
 * slogan and the category's line over, or finished artwork it writes nothing over (`hasWords`). `image` holds the
 * two sizes the banner is drawn from - `detail` for a phone, `zoom` for a screen - each in its formats.
 */
#[TypeScript]
final class ShopBannerData extends Data
{
    /**
     * @param  array<string, array<string, string>>  $image  size => format => address
     */
    public function __construct(
        public bool $hasWords,
        public array $image,
        public ?string $slogan = null,
        public ?string $line = null,
    ) {}
}
