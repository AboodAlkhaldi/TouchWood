<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A Catalog category a partner's form offers (changes-2026-12.md §2.2, Q13 (a)): its names, the path to it, whether it is switched on. */
#[TypeScript]
final class PartnerCategoryData extends Data
{
    public function __construct(
        public string $id,
        public string $nameAr,
        public string $nameEn,
        public string $pathAr,
        public string $pathEn,
        public bool $active,
    ) {}

    /**
     * @param  array{id: string, nameAr: string, nameEn: string, pathAr: string, pathEn: string, active: bool}  $read
     */
    public static function fromRead(array $read): self
    {
        return new self($read['id'], $read['nameAr'], $read['nameEn'], $read['pathAr'], $read['pathEn'], $read['active']);
    }
}
