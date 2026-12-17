<?php

declare(strict_types=1);

namespace Modules\Content\Application\Command\FillHomeSection;

/**
 * A home section's own form (content.md §1.4, W1's Edit): its words in `HomeSectionSettings`' shape. The logos band
 * keeps its heading alone: its logos are the store's partners ticked for the strip (changes-2026-12.md §2.4).
 * `version` is the one the form read.
 */
final readonly class FillHomeSection
{
    /**
     * @param  array<string, mixed>  $settings
     */
    public function __construct(
        public string $sectionId,
        public int $version,
        public array $settings,
        public bool $translated = false,
        public bool $read = false,
    ) {}
}
