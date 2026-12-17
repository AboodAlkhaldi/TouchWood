<?php

declare(strict_types=1);

namespace Modules\Content\Domain\ValueObject;

use Modules\Content\Domain\Exception\InvalidContentInput;
use Shared\Domain\Text\LatinDigits;

/**
 * A partner's place on the map (changes-2026-12.md §2.2, owner Q11 (a)), pasted from Google Maps: "lat, lng" as Google
 * copies a pin, or a Google Maps address holding them (`@24.7136,46.6753,15z`, `!3d24.7136!4d46.6753`, `q=` / `query=` /
 * `ll=` / `destination=` with "lat,lng"), an Arabic keyboard's digits, comma and decimal mark read as theirs. **Only the
 * two numbers are kept**, at most 6 decimals (about 10 cm), the
 * latitude from -90 to 90 and the longitude from -180 to 180. Anything else is refused (`map_point`). A short link
 * (`maps.app.goo.gl`) holds no numbers until it is opened, so it is refused too: the form says to paste the numbers.
 */
final readonly class MapPoint
{
    private const string NUMBER = '[-+]?\d{1,3}(?:\.\d+)?';

    private function __construct(
        public string $latitude,
        public string $longitude,
    ) {}

    /**
     * What was pasted, as a point; null when nothing was.
     *
     * @throws InvalidContentInput
     */
    public static function parse(string $attribute, ?string $pasted): ?self
    {
        // Digits typed on an Arabic keyboard are the same digits, and its decimal mark a point.
        $text = trim(str_replace('٫', '.', LatinDigits::of((string) $pasted)));

        if ($text === '') {
            return null;
        }

        $text = rawurldecode($text);
        $n = self::NUMBER;
        $patterns = [
            "/\\A({$n})\\s*[,،]\\s*({$n})\\z/u",
            "/!3d({$n})!4d({$n})/",
            "/@({$n}),({$n})(?:[,\\/z]|\\z)/",
            "/[?&](?:q|query|ll|destination|center)=({$n}),\\s*({$n})(?:[&#]|\\z)/",
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $found) === 1) {
                return self::of($attribute, $found[1], $found[2]);
            }
        }

        throw new InvalidContentInput($attribute, InvalidContentInput::MAP_POINT);
    }

    /**
     * Two numbers as they are kept.
     *
     * @throws InvalidContentInput
     */
    public static function of(string $attribute, string $latitude, string $longitude): self
    {
        $lat = (float) $latitude;
        $lng = (float) $longitude;

        if (! is_numeric($latitude) || ! is_numeric($longitude) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            throw new InvalidContentInput($attribute, InvalidContentInput::MAP_POINT);
        }

        return new self(self::number($lat), self::number($lng));
    }

    /** "lat,lng", as the map and the audit name it. */
    public function text(): string
    {
        return "{$this->latitude},{$this->longitude}";
    }

    /** At most 6 decimals, with no trailing zeros: 24.713600 is 24.7136. */
    private static function number(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
