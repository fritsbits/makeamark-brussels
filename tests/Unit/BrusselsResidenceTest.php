<?php

namespace Tests\Unit;

use App\Support\BrusselsResidence;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BrusselsResidenceTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_it_derives_residence(mixed $postalCode, mixed $municipality, string $expected): void
    {
        $this->assertSame($expected, BrusselsResidence::derive($postalCode, $municipality));
    }

    public static function cases(): array
    {
        return [
            'first Brussels code' => ['1000', 'Brussels', 'yes'],
            'last Brussels code' => ['1210', 'Sint-Joost-ten-Node', 'yes'],
            'first code outside' => ['1211', 'Zaventem', 'no'],
            'one below the range' => ['999', null, 'unknown'],
            'trailing spaces' => ['1000 ', 'Brussel', 'yes'],
            'B- prefix' => ['B-1000', null, 'yes'],
            'B prefix' => ['B1000', '', 'yes'],
            'BE prefix with a space' => ['BE 1050', 'Ixelles', 'yes'],
            'code with the city' => ['1000 Bruxelles', null, 'yes'],
            'postal code as an integer' => [1080, null, 'yes'],
            'Antwerp' => ['2000', 'Antwerpen', 'no'],
            'outside code, no municipality' => ['3000', null, 'no'],
            'foreign five-digit code' => ['75001', 'Paris', 'unknown'],
            'foreign code with letters' => ['1011 AB', 'Amsterdam', 'unknown'],
            'foreign code with a country prefix' => ['NL-1011', null, 'unknown'],
            'foreign code beats a Brussels name' => ['75001', 'Bruxelles', 'unknown'],
            'Brussels code, municipality elsewhere' => ['1000', 'Leuven', 'unknown'],
            'outside code, Brussels municipality' => ['3000', 'Ixelles', 'unknown'],
            'municipality alone, Brussels' => ['', 'Schaerbeek', 'yes'],
            'municipality alone, elsewhere' => [null, 'Leuven', 'unknown'],
            'both empty' => ['', '', 'unknown'],
            'both missing' => [null, null, 'unknown'],
            'only spaces' => ['  ', '  ', 'unknown'],
            'not a string' => [['1000'], ['Brussels'], 'unknown'],
            'French accents' => ['1050', 'Ixélles', 'yes'],
            'Dutch spelling' => ['1030', 'SCHAARBEEK', 'yes'],
            'saint spelled out' => ['1060', 'Saint Gilles', 'yes'],
            'abbreviated saint' => ['1080', 'st. jans molenbeek', 'yes'],
            'spaces for hyphens' => ['1170', 'Watermael Boitsfort', 'yes'],
            'Woluwe in French' => ['1200', 'Woluwe-Saint-Lambert', 'yes'],
            'English city name' => ['1000', 'City of Brussels', 'yes'],
            'section of the City of Brussels' => ['1020', 'Laeken', 'yes'],
        ];
    }

    public function test_every_municipality_is_recognised_in_three_spellings(): void
    {
        $names = [
            ['Anderlecht', 'Anderlecht'], ['Oudergem', 'Auderghem'], ['Sint-Agatha-Berchem', 'Berchem-Sainte-Agathe'],
            ['Brussel', 'Bruxelles'], ['Etterbeek', 'Etterbeek'], ['Evere', 'Evere'], ['Vorst', 'Forest'], ['Ganshoren', 'Ganshoren'],
            ['Elsene', 'Ixelles'], ['Jette', 'Jette'], ['Koekelberg', 'Koekelberg'], ['Sint-Jans-Molenbeek', 'Molenbeek-Saint-Jean'],
            ['Sint-Gillis', 'Saint-Gilles'], ['Sint-Joost-ten-Node', 'Saint-Josse-ten-Noode'], ['Schaarbeek', 'Schaerbeek'],
            ['Ukkel', 'Uccle'], ['Watermaal-Bosvoorde', 'Watermael-Boitsfort'], ['Sint-Lambrechts-Woluwe', 'Woluwe-Saint-Lambert'],
            ['Sint-Pieters-Woluwe', 'Woluwe-Saint-Pierre'],
        ];

        $this->assertCount(19, $names);

        foreach ($names as $variants) {
            foreach ($variants as $name) {
                $this->assertSame('yes', BrusselsResidence::derive(null, $name), $name);
            }
        }
    }
}
