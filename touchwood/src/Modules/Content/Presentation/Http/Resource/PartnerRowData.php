<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A row of Content › Partners (changes-2026-12.md §2.5): logo, names, kind, countries, state and the strip's tick. */
#[TypeScript]
final class PartnerRowData extends Data
{
    public function __construct(
        public string $id,
        public string $kind,
        public string $status,
        public bool $onStrip,
        public string $nameAr,
        public ?string $nameEn,
        public ?string $countryAr,
        public ?string $countryEn,
        public ?ContentImageData $logo,
    ) {}

    /**
     * @param  array{id: string, kind: string, status: string, onStrip: bool, nameAr: string, nameEn: string|null, countryAr: string|null, countryEn: string|null, logoMediaId: string|null}  $row
     * @param  array<string, ContentImageData>  $images  by media id
     */
    public static function fromRow(array $row, array $images): self
    {
        return new self($row['id'], $row['kind'], $row['status'], $row['onStrip'], $row['nameAr'], $row['nameEn'], $row['countryAr'], $row['countryEn'], $images[$row['logoMediaId'] ?? ''] ?? null);
    }
}
