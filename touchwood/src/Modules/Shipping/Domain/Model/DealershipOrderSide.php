<?php

declare(strict_types=1);

namespace Modules\Shipping\Domain\Model;

use Modules\Shipping\Domain\Exception\InvalidShippingInput;

/**
 * A dealership's order side (changes-2026-12.md §3.3; shipping.md §1.8): where its order emails go - 1 to 3, valid,
 * lower-cased, each once (Q29 (a)) - and in which language (Q27 (a)), on or off, internal notes for staff (1000), and the
 * areas it serves in fee groups: `areas` maps a place id to its fee in the store currency's smallest unit, or null for
 * "agreed with the dealership" (R2-6 (a)). Which places may be areas, and that each is one dealership's in the store, is
 * the save's to check: it needs Platform's places and the store's other dealerships.
 */
final class DealershipOrderSide
{
    public const int MOST_EMAILS = 3;

    public const int MOST_NOTES = 1000;

    public const int MOST_FEE = 100000000;

    /** An email address's longest (RFC 5321's path). */
    private const int MOST_EMAIL = 254;

    /**
     * @param  list<string>  $emails
     * @param  array<string, int|null>  $areas  place id => fee in minor units, or null
     */
    private function __construct(
        public readonly string $partnerId,
        public readonly string $storeId,
        public readonly array $emails,
        public readonly string $emailLocale,
        public readonly bool $active,
        public readonly ?string $notes,
        public readonly array $areas,
        public readonly int $version,
    ) {}

    /**
     * @param  list<string>  $emails  as typed: blanks are left out, the rest trimmed and lower-cased
     * @param  array<string, int|null>  $areas
     *
     * @throws InvalidShippingInput
     */
    public static function of(string $partnerId, string $storeId, array $emails, string $emailLocale, bool $active, ?string $notes, array $areas, int $version): self
    {
        $kept = [];

        foreach ($emails as $email) {
            $email = mb_strtolower(trim($email));

            if ($email === '') {
                continue;
            }

            if (mb_strlen($email) > self::MOST_EMAIL || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidShippingInput('emails', 'email');
            }

            if (in_array($email, $kept, true)) {
                throw new InvalidShippingInput('emails', 'distinct');
            }

            $kept[] = $email;
        }

        if ($kept === [] || count($kept) > self::MOST_EMAILS) {
            throw new InvalidShippingInput('emails', 'between 1 and '.self::MOST_EMAILS);
        }

        $locale = strtolower(trim($emailLocale));

        if (! in_array($locale, ['ar', 'en'], true)) {
            throw new InvalidShippingInput('email_locale', 'ar or en');
        }

        $notes = $notes === null || trim($notes) === '' ? null : trim($notes);

        if ($notes !== null && mb_strlen($notes) > self::MOST_NOTES) {
            throw new InvalidShippingInput('notes', 'at most '.self::MOST_NOTES);
        }

        foreach ($areas as $fee) {
            if ($fee !== null && ($fee < 0 || $fee > self::MOST_FEE)) {
                throw new InvalidShippingInput('areas', 'fee between 0 and '.self::MOST_FEE);
            }
        }

        return new self($partnerId, $storeId, $kept, $locale, $active, $notes, $areas, $version);
    }

    /**
     * The fee groups: each amount once, with its places; the places with no fee are in none.
     *
     * @return array<int, list<string>> amount => place ids
     */
    public function feeGroups(): array
    {
        $groups = [];

        foreach ($this->areas as $placeId => $fee) {
            if ($fee !== null) {
                $groups[$fee][] = (string) $placeId;
            }
        }

        ksort($groups);

        return $groups;
    }

    /**
     * What the audit log keeps of it: the language, on/off, the areas' count and the fees by value; the emails, the notes
     * and which places only as changed (ShippingAudit: the log is kept forever, and a country's places are many).
     *
     * @return array<string, string|null>
     */
    public function snapshot(): array
    {
        return [
            'emails' => implode(',', $this->emails),
            'language' => $this->emailLocale,
            'active' => $this->active ? 'true' : 'false',
            'notes' => $this->notes,
            'areas' => (string) count($this->areas),
            'fees' => implode(',', array_keys($this->feeGroups())),
            'area_places' => self::placesOf($this->areas),
        ];
    }

    /** @param  array<string, int|null>  $areas */
    private static function placesOf(array $areas): string
    {
        ksort($areas);

        return (string) json_encode($areas);
    }
}
