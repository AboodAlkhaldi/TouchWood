<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

use Modules\Sales\Application\Query\OrderDeliveryView;

/**
 * What the later parts of the work add to the PDF (changes-2026-12.md §6.2 #1): how the order is delivered and who receives
 * its money - the dealership it goes through with its phones, or "to be arranged", its fee or "agreed" (§3.4) - and the
 * staff member who placed it for the customer. The renderer draws a line for each one that is set.
 */
final readonly class OrderPdfExtra
{
    public function __construct(
        public ?OrderDeliveryView $delivery = null,
        /** The staff member's name; an empty string when it is not to be shown ("Our team"); null: the customer placed it. */
        public ?string $placedBy = null,
    ) {}
}
