<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

/** Draws an order's PDF (changes-2026-12.md §6): the bytes of one document in 'ar' or 'en'. Sales' own; Infrastructure binds it. */
interface OrderPdfRenderer
{
    public function render(OrderPdfView $order, string $locale): string;
}
