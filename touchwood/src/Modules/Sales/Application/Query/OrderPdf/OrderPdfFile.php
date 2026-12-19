<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

/** A made PDF: its bytes and the name it downloads as. Never stored. */
final readonly class OrderPdfFile
{
    public function __construct(
        public string $filename,
        public string $content,
    ) {}
}
