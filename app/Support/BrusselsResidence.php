<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Derives "lives in Brussels" for a Maker from the postal code and municipality they typed.
 *
 * Postal codes 1000-1210 are Brussels-Capital. The municipality name is a second signal.
 * When the two disagree, or the postal code is not a Belgian one, the answer is unknown.
 */
class BrusselsResidence
{
    public const YES = 'yes';

    public const NO = 'no';

    public const UNKNOWN = 'unknown';

    /** The 19 municipalities and the sections of the City of Brussels, in Dutch, French and English. */
    private const MUNICIPALITIES = [
        'Anderlecht',
        'Oudergem', 'Auderghem',
        'Sint-Agatha-Berchem', 'Berchem-Sainte-Agathe', 'Berchem-Saint-Agatha',
        'Brussel', 'Brussels', 'Bruxelles', 'City of Brussels', 'Brussel-Stad', 'Bruxelles-Ville', 'Brussels City',
        'Laken', 'Laeken', 'Haren', 'Neder-Over-Heembeek',
        'Etterbeek',
        'Evere',
        'Vorst', 'Forest',
        'Ganshoren',
        'Elsene', 'Ixelles',
        'Jette',
        'Koekelberg',
        'Sint-Jans-Molenbeek', 'Molenbeek-Saint-Jean', 'Molenbeek',
        'Sint-Gillis', 'Saint-Gilles',
        'Sint-Joost-ten-Node', 'Saint-Josse-ten-Noode', 'Saint-Josse',
        'Schaarbeek', 'Schaerbeek',
        'Ukkel', 'Uccle',
        'Watermaal-Bosvoorde', 'Watermael-Boitsfort',
        'Sint-Lambrechts-Woluwe', 'Woluwe-Saint-Lambert',
        'Sint-Pieters-Woluwe', 'Woluwe-Saint-Pierre',
    ];

    /** @return 'yes'|'no'|'unknown' */
    public static function derive(mixed $postalCode, mixed $municipality): string
    {
        $postal = self::postalSignal($postalCode);
        $place = self::municipalitySignal($municipality);

        if ($postal === null) {
            // A foreign or unreadable postal code settles nothing; a missing one leaves the municipality to speak.
            return self::isBlank($postalCode) && $place === self::YES ? self::YES : self::UNKNOWN;
        }

        if ($place === null) {
            return $postal;
        }

        return $postal === $place ? $postal : self::UNKNOWN;
    }

    public static function options(): array
    {
        return [self::YES => 'Brussels', self::NO => 'Outside Brussels', self::UNKNOWN => 'Unknown'];
    }

    public static function label(?string $value): string
    {
        return self::options()[$value ?? self::UNKNOWN] ?? 'Unknown';
    }

    /** Brussels, outside, or null when the value is not a Belgian postal code. Tolerates "1000 ", "B-1000" and "B1000". */
    private static function postalSignal(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        // Four digits, an optional "B" or "BE" prefix, and at most a city name after them.
        if (preg_match('/\A(?:BE?[\s-]*)?(\d{4})(?:[\s,-]+\p{L}{3}.*)?\z/iu', trim((string) $value), $match) !== 1) {
            return null;
        }

        return (int) $match[1] >= 1000 && (int) $match[1] <= 1210 ? self::YES : self::NO;
    }

    /** Brussels when the name is one of the municipalities; null when it is empty or not recognised. */
    private static function municipalitySignal(mixed $value): ?string
    {
        if (! is_string($value) || self::isBlank($value)) {
            return null;
        }

        return in_array(self::fold($value), self::folded(), true) ? self::YES : self::NO;
    }

    private static function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    /** Lowercase, no accents, "saint", "sainte" and "sint" as "st", and no spaces or hyphens. */
    private static function fold(string $name): string
    {
        $name = Str::of($name)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()
            ->replaceMatches('/\b(?:saint|sainte|sint)\b/', 'st');

        return str_replace(' ', '', (string) $name);
    }

    /** @return list<string> */
    private static function folded(): array
    {
        static $folded;

        return $folded ??= array_map(self::fold(...), self::MUNICIPALITIES);
    }
}
