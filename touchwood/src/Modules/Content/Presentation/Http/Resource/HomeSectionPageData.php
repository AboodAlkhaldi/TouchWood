<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A home section's own page (content.md §1.4, §4.4 W1 Edit): its fields by type, the icons on offer, and for the logos
 * band how many partners its strip shows now and from how many it is drawn (changes-2026-12.md §2.4).
 */
#[TypeScript]
final class HomeSectionPageData extends Data
{
    /**
     * @param  list<string>  $icons
     */
    public function __construct(
        public ContentStoreData $store,
        public HomeSectionData $section,
        public int $strip,
        public int $stripMinimum,
        public array $icons,
        public bool $translationReady,
    ) {}
}
