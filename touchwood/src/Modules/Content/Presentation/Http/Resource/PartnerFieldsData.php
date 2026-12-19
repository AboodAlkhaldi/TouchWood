<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A partner's own fields as its form shows them (changes-2026-12.md §2.2): its kind, logo, map point ("lat,lng"), phones
 * in E.164, website, the categories it worked on (Catalog's ids, in order) and the home strip's tick.
 */
#[TypeScript]
final class PartnerFieldsData extends Data
{
    /**
     * @param  list<string>  $phones
     * @param  list<string>  $categories
     */
    public function __construct(
        public string $kind,
        public ?string $logoMediaId,
        public ?string $mapPoint,
        public array $phones,
        public ?string $website,
        public array $categories,
        public bool $onStrip,
    ) {}

    public static function fromRead(mixed $read): ?self
    {
        if (! is_array($read) || ! is_string($read['kind'] ?? null)) {
            return null;
        }

        $text = static fn (string $key): ?string => is_string($read[$key] ?? null) && $read[$key] !== '' ? $read[$key] : null;
        $list = static fn (string $key): array => array_values(array_filter(is_array($read[$key] ?? null) ? $read[$key] : [], is_string(...)));

        return new self($read['kind'], $text('logoMediaId'), $text('mapPoint'), $list('phones'), $text('website'), $list('categories'), ($read['onStrip'] ?? false) === true);
    }
}
