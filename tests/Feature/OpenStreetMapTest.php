<?php

namespace Tests\Feature;

use App\Services\Places\OpenStreetMap;
use App\Support\Links;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Respostas simuladas do Overpass: nenhum pedido de verdade sai do teste. */
class OpenStreetMapTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);
    }

    public function test_comida_filtra_ordena_e_so_aceita_site_https(): void
    {
        Http::fake(['*' => Http::response(['elements' => [
            ['type' => 'node', 'id' => 1, 'lat' => 48.8, 'lon' => 2.3, 'tags' => ['amenity' => 'cafe', 'name' => 'Café Simples']],
            ['type' => 'way', 'id' => 2, 'center' => ['lat' => 48.8, 'lon' => 2.3], 'tags' => [
                'amenity' => 'restaurant', 'name' => 'Le Bistrot', 'cuisine' => 'french;regional',
                'website' => 'https://lebistrot.fr', 'opening_hours' => 'Mo-Su 12:00-23:00', 'addr:street' => 'Rue X', 'addr:housenumber' => '3',
            ]],
            ['type' => 'node', 'id' => 3, 'lat' => 48.8, 'lon' => 2.3, 'tags' => ['amenity' => 'bar', 'name' => 'Bar Perigoso', 'website' => 'javascript:alert(1)']],
            ['type' => 'node', 'id' => 4, 'lat' => 48.8, 'lon' => 2.3, 'tags' => ['amenity' => 'bank', 'name' => 'Banco']],   // não é comida
            ['type' => 'node', 'id' => 5, 'lat' => 48.8, 'lon' => 2.3, 'tags' => ['amenity' => 'cafe']],                      // sem nome
        ]])]);

        $list = (new OpenStreetMap)->food(48.85, 2.35);

        $this->assertSame('Le Bistrot', $list[0]['name']);
        $this->assertSame(['french', 'regional'], $list[0]['cuisine']);
        $this->assertSame('https://www.openstreetmap.org/way/2', $list[0]['osm']);
        $this->assertCount(3, $list);
        $this->assertNull(collect($list)->firstWhere('name', 'Bar Perigoso')['website']);
    }

    public function test_ver_precos_leva_nome_datas_e_pessoas(): void
    {
        $l = Links::stay('Hôtel du Louvre', 'Paris', 'França', 3, '2027-06-01', '2027-06-05');

        $this->assertStringContainsString('ss=H%C3%B4tel%20du%20Louvre%2C%20Paris%2C%20Fran%C3%A7a', $l['booking'][1]);
        $this->assertStringContainsString('group_adults=3', $l['booking'][1]);
        $this->assertStringContainsString('checkin=2027-06-01&checkout=2027-06-05', $l['airbnb'][1]);
    }
}
