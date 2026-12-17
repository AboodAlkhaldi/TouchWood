<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\External;

use Collator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\JoinClause;
use Modules\Content\Domain\Model\PartnerKind;
use Modules\Content\Domain\Model\Publication;
use Modules\Content\Public\Contracts\DealershipPartners;
use Modules\Content\Public\Dto\DealershipPartnerDto;
use Modules\Platform\Public\Dto\TranslatedTextDto;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;
use stdClass;

/**
 * A store's dealerships for Shipping (changes-2026-12.md §3.3): the partners of kind Dealership with their names, phones and
 * whether they are published. One query; sorted by name in the language here, as the screens sort places.
 */
final readonly class DatabaseDealershipPartners implements DealershipPartners
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function ofStore(StoreId $store, string $locale, ?array $ids = null): array
    {
        $query = $this->db->table('content.partners as p')
            ->join('content.partner_translations as ar', static fn (JoinClause $text) => $text->on('ar.partner_id', '=', 'p.id')->where('ar.locale', 'ar'))
            ->leftJoin('content.partner_translations as en', static fn (JoinClause $text) => $text->on('en.partner_id', '=', 'p.id')->where('en.locale', 'en'))
            ->where('p.store_id', strtolower($store->value))
            ->where('p.kind', PartnerKind::Dealership->value);

        if ($ids !== null) {
            // A malformed id is no partner: never sent to a ulid column.
            $ids = array_values(array_filter(array_map(static fn (string $id): string => strtolower(trim($id)), $ids), Ulids::valid(...)));

            if ($ids === []) {
                return [];
            }

            $query->whereIn('p.id', $ids);
        }

        /** @var list<stdClass> $rows */
        $rows = $query->get(['p.id', 'p.store_id', 'p.status', 'p.phones', 'ar.title as name_ar', 'en.title as name_en'])->all();

        $partners = array_map(static function (stdClass $row): DealershipPartnerDto {
            $phones = json_decode((string) $row->phones, true);
            $nameEn = is_string($row->name_en) && trim($row->name_en) !== '' ? $row->name_en : (string) $row->name_ar;

            return new DealershipPartnerDto(
                strtolower((string) $row->id),
                strtolower((string) $row->store_id),
                new TranslatedTextDto((string) $row->name_ar, $nameEn),
                is_array($phones) ? array_values(array_filter($phones, is_string(...))) : [],
                $row->status === Publication::Published->value,
            );
        }, $rows);

        $collator = new Collator($locale === 'en' ? 'en' : 'ar');
        usort($partners, static fn (DealershipPartnerDto $a, DealershipPartnerDto $b): int => (int) $collator->compare($a->name->in($locale), $b->name->in($locale)) ?: strcmp($a->id, $b->id));

        return $partners;
    }
}
