<?php

declare(strict_types=1);

namespace Modules\Content\Domain\Model;

/**
 * A partner's kind (changes-2026-12.md §2.2, owner R2-3 (b), Q8 (a)): a company we worked with, or a dealership - the
 * same page, shown as a label and a filter. A dealership's order side (areas, emails, fees) is a later part (§3); here
 * the kind asks only for a phone to publish.
 */
enum PartnerKind: string
{
    case Partner = 'PARTNER';
    case Dealership = 'DEALERSHIP';
}
