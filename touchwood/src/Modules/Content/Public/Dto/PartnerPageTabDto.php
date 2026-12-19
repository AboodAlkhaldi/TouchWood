<?php

declare(strict_types=1);

namespace Modules\Content\Public\Dto;

/** A tab another module adds to a partner's panel page (changes-2026-12.md §2.5, P8): its words and where it opens. */
final readonly class PartnerPageTabDto
{
    public function __construct(
        public string $label,
        public string $href,
    ) {}
}
