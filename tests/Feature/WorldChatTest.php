<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\User;
use App\Services\Places\WorldPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** O chat do World pede ao "cérebro" com dados reais e as sugestões viram cards em Ideias. */
class WorldChatTest extends TestCase
{
    use RefreshDatabase;

    private function setup2(): array
    {
        $owner = User::factory()->create();
        $trip = Trip::create(['owner_id' => $owner->id, 'country' => 'FR', 'people' => 2, 'reserve' => 10, 'cur_code' => 'EUR']);
        $trip->users()->attach($owner->id, ['role' => 'owner']);
        $trip->items()->create(['name' => 'Louvre Museum', 'kind' => 'place', 'tier' => '', 'position' => 1, 'cur' => 'BRL']);

        // "cérebro" simulado: devolve uma sugestão e guarda o que recebeu
        $fake = new class extends WorldPlanner
        {
            public array $got = [];

            public function __construct() {}

            public function suggest(array $in, array $trip, array $skip = []): array
            {
                $this->got = compact('in', 'trip', 'skip');

                return [['name' => 'Sainte-Chapelle', 'kind' => 'place', 'city' => 'Paris', 'cost' => 200, 'free' => false, 'onsite' => false,
                    'notes' => 'A royal chapel.', 'link' => 'https://example.org', 'buy' => '', 'buy_note' => '', 'checked' => true, 'source' => 'OpenTripMap', 'fame' => 60]];
            }
        };
        $this->app->instance(WorldPlanner::class, $fake);

        return [$owner, $trip, $fake];
    }

    private function body(array $extra = []): array
    {
        return $extra + ['provider' => 'world', 'kinds' => ['place'], 'interests' => ['História'], 'cities' => 'Paris',
            'budget' => 0, 'per' => 'total', 'focus' => 'equilibrado', 'pace' => 'moderado', 'count' => 8];
    }

    public function test_world_sugere_com_os_dados_da_viagem_e_ignora_o_que_ja_esta_no_quadro(): void
    {
        [$owner, $trip, $fake] = $this->setup2();

        $this->actingAs($owner)->postJson(route('trips.suggest', $trip), $this->body())
            ->assertOk()->assertJsonPath('suggestions.0.name', 'Sainte-Chapelle')->assertJsonPath('source', 'world');

        $this->assertSame('França', $fake->got['trip']['countryName']);
        $this->assertSame(['Louvre Museum'], $fake->got['skip']);
    }

    public function test_world_precisa_de_cidade(): void
    {
        [$owner, $trip] = $this->setup2();

        $this->actingAs($owner)->postJson(route('trips.suggest', $trip), $this->body(['cities' => '']))
            ->assertStatus(422)->assertJsonPath('code', 'no_city');
    }
}
