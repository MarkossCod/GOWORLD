<?php

namespace Tests\Feature;

use App\Services\Places\OpenStreetMap;
use App\Services\Places\OpenTripMap;
use App\Services\Places\Wikidata;
use App\Services\Places\WorldPlanner;
use Tests\TestCase;

/** O cérebro do World com fontes simuladas: tira lixo e repetidos, respeita o quadro e o limite de hotéis. */
class WorldPlannerTest extends TestCase
{
    private function planner(?Wikidata $wiki = null): WorldPlanner
    {
        $otm = new class extends OpenTripMap
        {
            public function city(string $name, string $country): array { return ['name' => $name, 'lat' => 48.853, 'lon' => 2.349, 'country' => $country]; }

            public function around(float $lat, float $lon, array $kinds, int $radius = 8000, int $limit = 500, string $rate = '2'): array
            {
                $p = fn ($x, $n, $k, $la = 48.853, $lo = 2.349) => ['xid' => $x, 'name' => $n, 'kinds' => explode(',', $k), 'rate' => '7', 'lat' => $la, 'lon' => $lo, 'dist' => 100, 'wikidata' => 'Q'.ord($x)];

                return [
                    $p('A', 'Notre-Dame', 'railway_stations,industrial_facilities,religion'),
                    $p('B', 'Cathedral of Notre Dame', 'religion,cathedrals'),
                    $p('C', 'Notre Dame', 'religion,cathedrals'),
                    $p('D', 'Louvre Museum', 'cultural,museums', 48.861, 2.336),
                    $p('E', 'Eiffel Tower', 'architecture,towers', 48.858, 2.294),
                    $p('F', 'Tour Eiffel', 'architecture,towers', 48.858, 2.2945),
                ];
            }

            public function details(string $xid): array { return ['text' => 'A famous place. More.', 'url' => 'https://example.org/'.$xid, 'wikipedia' => null]; }
        };
        $osm = new class extends OpenStreetMap
        {
            public function food(float $lat, float $lon, int $radius = 2500): array { return []; }

            public function stays(float $lat, float $lon, int $radius = 3000): array
            {
                return array_map(fn ($n) => ['name' => "Hotel $n", 'type' => 'hotel', 'label' => 'Hotel', 'cuisine' => [], 'stars' => 3, 'website' => null,
                    'address' => null, 'hours' => null, 'lat' => 48.8 + $n / 100, 'lon' => 2.3, 'quality' => 3, 'osm' => ''], range(1, 10));
            }
        };

        // sem fama informada: Wikidata simulado que não sabe nada (nenhum pedido de verdade)
        $wiki ??= new class extends Wikidata
        {
            public function fame(array $ids): array { return []; }

            public function portuguese(array $ids): array { return []; }

            public function types(array $ids): array { return []; }
        };

        return new WorldPlanner($otm, $osm, $wiki);
    }

    public function test_sugestoes_sem_lixo_sem_repetidos_e_com_limite_de_hotel(): void
    {
        $trip = ['country' => 'FR', 'countryName' => 'França', 'people' => 2, 'nights' => 3, 'start' => '2027-06-01', 'end' => '2027-06-04'];
        $in = ['kinds' => ['place', 'hotel'], 'cities' => 'Paris', 'interests' => [], 'budget' => 0, 'per' => 'total', 'pace' => 'moderado', 'focus' => 'equilibrado', 'count' => 8];

        $names = array_column($this->planner()->suggest($in, $trip, ['Louvre Museum']), 'name');

        $this->assertNotContains('Notre-Dame', $names);              // estação de metrô
        $this->assertNotContains('Louvre Museum', $names);           // já está no quadro
        $this->assertCount(1, array_filter($names, fn ($n) => str_contains($n, 'Notre')));
        $this->assertCount(1, array_filter($names, fn ($n) => str_contains($n, 'Eiffel')));
        $this->assertCount(2, array_filter($names, fn ($n) => str_starts_with($n, 'Hotel ')));
    }

    public function test_hotel_leva_ver_precos_com_datas(): void
    {
        $trip = ['country' => 'FR', 'countryName' => 'França', 'people' => 3, 'nights' => 3, 'start' => '2027-06-01', 'end' => '2027-06-04'];
        $in = ['kinds' => ['hotel'], 'cities' => 'Paris', 'interests' => [], 'budget' => 0, 'per' => 'total', 'pace' => 'moderado', 'focus' => 'equilibrado', 'count' => 4];

        $hotel = $this->planner()->suggest($in, $trip)[0];

        $this->assertStringContainsString('booking.com', $hotel['buy']);
        $this->assertStringContainsString('group_adults=3', $hotel['buy']);
        $this->assertStringContainsString('checkin=2027-06-01', $hotel['buy']);
    }

    public function test_lugar_famoso_vem_primeiro(): void
    {
        // Louvre (xid D => Q68) aparece em 230 Wikipédias; o resto em quase nenhuma
        $wiki = new class extends Wikidata
        {
            public function fame(array $ids): array { return ['Q68' => 230]; }

            public function types(array $ids): array { return ['Q66' => ['Q5']]; }   // "Notre Dame" (xid B) = uma pessoa: sai

            public function portuguese(array $ids): array { return ['Q68' => ['text' => 'O Museu do Louvre é o maior museu de arte do mundo e fica no centro de Paris. Foi inaugurado em 1793.', 'url' => 'https://pt.wikipedia.org/wiki/Museu_do_Louvre']]; }
        };
        $trip = ['country' => 'FR', 'countryName' => 'França', 'people' => 2, 'nights' => 3, 'start' => null, 'end' => null];
        $in = ['kinds' => ['place'], 'cities' => 'Paris', 'interests' => [], 'budget' => 0, 'per' => 'total', 'pace' => 'moderado', 'focus' => 'equilibrado', 'count' => 3];

        $first = $this->planner($wiki)->suggest($in, $trip)[0];
        $this->assertSame('Louvre Museum', $first['name']);
        $this->assertSame('O Museu do Louvre é o maior museu de arte do mundo e fica no centro de Paris.', $first['notes']);   // 1ª frase da Wikipédia em português
    }
}
