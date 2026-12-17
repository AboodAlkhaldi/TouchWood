<?php

declare(strict_types=1);

use Modules\Content\Domain\Exception\InvalidContentInput;
use Modules\Content\Domain\ValueObject\MapPoint;

/*
| A partner's place on the map (changes-2026-12.md §2.2, owner Q11 (a)): what staff paste from Google Maps - the two
| numbers, or an address holding them - kept as the two numbers alone, at most 6 decimals, in range.
*/

/** The point kept from a paste, as "lat,lng"; the refusal's rule when there is none. */
function mapPointOf(?string $pasted): ?string
{
    try {
        return MapPoint::parse('map_point', $pasted)?->text();
    } catch (InvalidContentInput $refused) {
        return "{$refused->attribute}:{$refused->rule}";
    }
}

it('keeps only the two numbers of what is pasted from Google Maps', function (string $pasted, string $kept) {
    expect(mapPointOf($pasted))->toBe($kept);
})->with([
    'the numbers Google copies' => ['24.7136, 46.6753', '24.7136,46.6753'],
    'no space, a minus' => ['-33.8688,151.2093', '-33.8688,151.2093'],
    'an Arabic keyboard\'s digits, comma and decimal mark' => ['٢٤٫٧١٣٦، ٤٦٫٦٧٥٣', '24.7136,46.6753'],
    'Arabic-Indic digits with a point' => ['٢٤.٧١٣٦, ٤٦.٦٧٥٣', '24.7136,46.6753'],
    'a place\'s address: the pin, not the view' => ['https://www.google.com/maps/place/Kingdom+Centre/@24.7100000,46.6700000,17z/data=!3m1!4b1!4m6!3m5!1s0x0:0x0!8m2!3d24.7113!4d46.6744', '24.7113,46.6744'],
    'a view\'s address' => ['https://www.google.com/maps/@21.4858,39.1925,15z', '21.4858,39.1925'],
    'a search address' => ['https://www.google.com/maps/search/?api=1&query=30.0444,31.2357', '30.0444,31.2357'],
    'q=' => ['https://maps.google.com/?q=30.0444,31.2357&z=12', '30.0444,31.2357'],
    'more than 6 decimals' => ['24.71361234, 46.67531234', '24.713612,46.675312'],
    'trailing zeros' => ['24.700000, 46.000000', '24.7,46'],
]);

it('keeps nothing when nothing is pasted', function () {
    expect(mapPointOf(null))->toBeNull()
        ->and(mapPointOf('   '))->toBeNull();
});

it('refuses what holds no place, or one out of range', function (string $pasted) {
    expect(mapPointOf($pasted))->toBe('map_point:map_point');
})->with([
    'words' => ['Riyadh, Olaya Street'],
    'a short link' => ['https://maps.app.goo.gl/AbCdEf12345'],
    'one number' => ['24.7136'],
    'a latitude past 90' => ['91, 46'],
    'a longitude past 180' => ['24, 181'],
    'a latitude below -90' => ['-90.5, 10'],
]);
