<?php

declare(strict_types=1);

namespace Modules\Content\Application\Command\PublishPartner;

/** **Publish Partner** (content.md §1.13b, §4.1, Content › Partners), at the version the form read. */
final readonly class PublishPartner
{
    public function __construct(
        public string $id,
        public int $version,
        /** "I read the translated English." ticked (§1.3, P14). */
        public bool $read = false,
    ) {}
}
