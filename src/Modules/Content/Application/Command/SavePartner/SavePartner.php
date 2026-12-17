<?php

declare(strict_types=1);

namespace Modules\Content\Application\Command\SavePartner;

use Modules\Content\Application\Documents\DocumentInput;

/** a partner's form saved (content.md §1.13b, Content › Partners): a new draft, or the one it is, at the version the form read. */
final readonly class SavePartner
{
    public function __construct(
        public DocumentInput $input,
    ) {}
}
