<?php

declare(strict_types=1);

namespace Modules\Content\Application\Command\DeletePartner;

/** **Delete Partner…** (content.md §1.1 rule 11, Content › Partners): a draft only, for good. */
final readonly class DeletePartner
{
    public function __construct(
        public string $id,
    ) {}
}
