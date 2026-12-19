<?php

declare(strict_types=1);

namespace Modules\Content\Domain\Model;

use Modules\Content\Domain\ValueObject\MapPoint;

/**
 * What a partner adds to a published item (changes-2026-12.md §2.2; content.md §1.13b): its kind, its logo (a media id,
 * required to publish), its map point (optional), 0 to 3 phones in E.164 (at least one for a dealership, to publish),
 * its https website, the categories it worked on (Catalog's ids, in order), and whether the home strip shows it - the
 * strip's order is its own (`content.partners.strip_position`, dragged on the list).
 */
final readonly class PartnerFacts
{
    /**
     * @param  list<string>  $phones
     * @param  list<string>  $categories
     */
    public function __construct(
        public PartnerKind $kind,
        public ?string $logoMediaId,
        public ?MapPoint $point,
        public array $phones,
        public ?string $website,
        public array $categories,
        public bool $onStrip,
    ) {}

    /**
     * @return array<string, bool|int|string|null> its short fields, as the audit records them
     */
    public function fields(): array
    {
        return [
            'kind' => $this->kind->value,
            'logo_media' => $this->logoMediaId,
            'map_point' => $this->point?->text(),
            'phones' => $this->phones === [] ? null : implode(',', $this->phones),
            'website' => $this->website,
            'categories' => $this->categories === [] ? null : implode(',', $this->categories),
            'on_strip' => $this->onStrip,
        ];
    }
}
