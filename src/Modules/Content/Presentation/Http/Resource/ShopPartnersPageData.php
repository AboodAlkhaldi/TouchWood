<?php

declare(strict_types=1);

namespace Modules\Content\Presentation\Http\Resource;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The partners (changes-2026-12.md §2.3; content.md §1.13b): each published partner's logo, name, kind, city and country,
 * in the home strip's order, filtered by kind and country (owner Q14 (a)); the kinds and countries on offer are those of
 * the store's published partners, and the ones chosen.
 */
#[TypeScript]
final class ShopPartnersPageData extends Data
{
    /**
     * @param  list<array{id: string, kind: string, name: string, slug: string, city: string|null, country: string|null, logo: array<string, array<string, string>>|null}>  $partners
     * @param  list<string>  $kinds
     * @param  list<string>  $countries
     */
    public function __construct(
        public array $partners,
        public array $kinds,
        public array $countries,
        public ?string $kind,
        public ?string $country,
        public ContentAddressData $address,
        public ContentHeadData $head,
    ) {}
}
