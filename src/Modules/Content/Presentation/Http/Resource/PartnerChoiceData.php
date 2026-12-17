<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A partner a project may pick (changes-2026-12.md §2.4): its names and whether it is published (only then is it linked). */
#[TypeScript]
final class PartnerChoiceData extends Data
{
    public function __construct(
        public string $id,
        public string $nameAr,
        public ?string $nameEn,
        public bool $published,
    ) {}

    /**
     * @param  array{id: string, nameAr: string, nameEn: string|null, published: bool}  $read
     */
    public static function fromRead(array $read): self
    {
        return new self($read['id'], $read['nameAr'], $read['nameEn'], $read['published']);
    }
}
