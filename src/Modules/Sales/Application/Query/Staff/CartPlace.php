<?php

declare(strict_types=1);

namespace Modules\Sales\Application\Query\Staff;

use Carbon\CarbonImmutable;
use Shared\Infrastructure\Persistence\Ulids;
use Throwable;

/**
 * Where a page of carts ended (changes-2026-12.md §4.2): the last cart's last change and its id, carried in the
 * Show More address as one opaque word, so the next page starts there even if that cart changed or was emptied
 * since. Anything else is no place.
 */
final readonly class CartPlace
{
    private function __construct(
        public string $at,
        public string $id,
    ) {}

    public static function of(string $at, string $id): self
    {
        return new self($at, $id);
    }

    /** The word for the address. */
    public function word(): string
    {
        return rtrim(strtr(base64_encode($this->at.'|'.$this->id), '+/', '-_'), '=');
    }

    /** The place a word names, or null when it names none. */
    public static function fromWord(string $word): ?self
    {
        $plain = base64_decode(strtr(trim($word), '-_', '+/'), true);

        if ($plain === false || substr_count($plain, '|') !== 1) {
            return null;
        }

        [$at, $id] = explode('|', $plain);
        $id = strtolower($id);

        if (! Ulids::valid($id)) {
            return null;
        }

        try {
            CarbonImmutable::parse($at);
        } catch (Throwable) {
            return null;
        }

        return new self($at, $id);
    }
}
