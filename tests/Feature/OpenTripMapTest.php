<?php

namespace Tests\Feature;

use App\Services\Places\OpenTripMap;
use App\Services\Places\PlacesException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Respostas simuladas: nenhum pedido de verdade sai do teste. */
class OpenTripMapTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.opentripmap.key' => 'teste', 'cache.default' => 'array']);
    }

    public function test_acha_a_cidade_e_ordena_os_lugares_pela_nota(): void
    {
        Http::fake([
            '*/geoname*' => Http::response(['status' => 'OK', 'name' => 'Paris', 'country' => 'FR', 'lat' => 48.85, 'lon' => 2.35]),
            '*/radius*' => Http::response([
                ['xid' => 'A', 'name' => 'Parque', 'kinds' => 'natural,gardens', 'rate' => 2, 'point' => ['lat' => 1, 'lon' => 2]],
                ['xid' => 'B', 'name' => 'Louvre', 'kinds' => 'cultural,museums', 'rate' => '3h', 'point' => ['lat' => 1, 'lon' => 2]],
                ['xid' => 'C', 'name' => '', 'kinds' => 'other', 'rate' => 3],          // sem nome: descartado
                ['xid' => 'D', 'name' => 'Louvre', 'kinds' => 'museums', 'rate' => 1],  // repetido: descartado
            ]),
        ]);
        $otm = new OpenTripMap;
        $c = $otm->city('Paris', 'FR');
        $list = $otm->around($c['lat'], $c['lon'], ['interesting_places']);

        $this->assertSame(['Louvre', 'Parque'], array_column($list, 'name'));
        $this->assertSame(['cultural', 'museums'], $list[0]['kinds']);
    }

    public function test_sem_chave_avisa_e_nao_chama_a_api(): void
    {
        config(['services.opentripmap.key' => null]);
        Http::fake();
        try {
            (new OpenTripMap)->city('Paris', 'FR');
            $this->fail('deveria ter avisado da falta de chave');
        } catch (PlacesException $e) {
            $this->assertSame('no_key', $e->reason);
        }
        Http::assertNothingSent();
    }

    public function test_cidade_inexistente_avisa(): void
    {
        Http::fake(['*/geoname*' => Http::response(['status' => 'NOT_FOUND'])]);
        $this->expectExceptionObject(new PlacesException('not_found'));
        (new OpenTripMap)->city('Xyzabc', 'FR');
    }
}
