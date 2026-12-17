<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A published partner's page (changes-2026-12.md §2.3; content.md §1.13b): its logo, name, kind, city and country; its
 * about's blocks with their files; its photos (every ready size, for the projects' gallery and viewer); its phones in
 * E.164, opening hours and https website; the map - `map` is Google's embed address, or null with no key, when
 * `mapLink` opens Google Maps instead; both null with neither a point nor an address - the categories it worked on as
 * tiles of this shopper's menu, and the products as the shop's cards for this shopper.
 */
#[TypeScript]
final class ShopPartnerPageData extends Data
{
    /**
     * @param  array<string, array<string, string>>|null  $logo
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<int, array{src: string|null, width: int|null, height: int|null}>  $images  by the block's `ref`
     * @param  list<array<string, array<string, string>>>  $photos
     * @param  list<string>  $phones
     * @param  list<array{name: string, slug: string, photo: array<string, array<string, string>>|null}>  $categories
     * @param  list<array<string, mixed>>  $products
     * @param  array<string, mixed>  $cardFacts
     */
    public function __construct(
        public string $name,
        public string $kind,
        public ?array $logo,
        public ?string $city,
        public ?string $country,
        public ?string $addressLine,
        public array $blocks,
        public array $images,
        public array $photos,
        public array $phones,
        public ?string $hours,
        public ?string $website,
        public ?string $map,
        public ?string $mapLink,
        public array $categories,
        public array $products,
        public array $cardFacts,
        public ContentAddressData $address,
        public ContentHeadData $head,
    ) {}
}
