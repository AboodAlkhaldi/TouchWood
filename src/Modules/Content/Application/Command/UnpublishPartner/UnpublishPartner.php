<?php

declare(strict_types=1);

namespace Modules\Content\Application\Command\UnpublishPartner;

/** **Unpublish Partner** (content.md §1.13b, §4.1, Content › Partners), at the version the form read. */
final readonly class UnpublishPartner
{
    public function __construct(
        public string $id,
        public int $version,
    ) {}
}
