<?php

declare(strict_types=1);

namespace Modules\Sales\Presentation\Http\Resource;

use Modules\Platform\Public\Dto\MoneyData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A customer's cart in the panel's Carts list (changes-2026-12.md §4.2): who, how much is in it, what it comes to today, its last change. */
#[TypeScript]
final class StaffCartRowData extends Data
{
    public function __construct(
        public string $id,
        public string $customerId,
        public string $customerName,
        /** INDIVIDUAL or COMPANY. */
        public string $accountType,
        /** E.164, for Call and WhatsApp; null when the reader may not see the customer's contact details. */
        public ?string $phone,
        /** Whether the reader may open the customer's page. */
        public bool $mayOpen,
        public int $lines,
        public int $pieces,
        /** At today's prices; null when no line has one. */
        public ?MoneyData $value,
        public string $updatedAt,
    ) {}
}
