<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\OrderPdf;

final readonly class OrderPdf
{
    /** @param  string  $language  'ar' or 'en': the PDF's language, chosen at download, whatever the panel's */
    public function __construct(
        public string $orderId,
        public string $language,
    ) {}
}
