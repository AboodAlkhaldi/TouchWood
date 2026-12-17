<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

/**
 * What a later part of the work adds to the PDF (changes-2026-12.md §6.2 #1): the dealership an order
 * goes through, and the staff member who placed it for the customer. Null on the view until they exist;
 * the renderer draws a line for each one that is set.
 */
final readonly class OrderPdfExtra
{
    public function __construct(
        public ?string $dealership = null,
        public ?string $placedBy = null,
    ) {}
}
