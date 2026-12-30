<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\TripInvite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Regras de acesso do GoWorld: login, convites e papéis (dono / editor / leitor). */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    private function tripOf(User $owner): Trip
    {
        $trip = Trip::create(['owner_id' => $owner->id, 'country' => 'FR', 'people' => 2, 'reserve' => 10, 'cur_code' => 'EUR']);
        $trip->users()->attach($owner->id, ['role' => 'owner']);

        return $trip;
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_quem_nao_participa_nao_ve_nem_convida(): void
    {
        $trip = $this->tripOf(User::factory()->create());
        $other = User::factory()->create();

        $this->actingAs($other)->post(route('trips.open', $trip))->assertForbidden();
        $this->actingAs($other)->post(route('invites.store', $trip), ['role' => 'editor', 'days' => '7'])->assertForbidden();
    }

    public function test_convite_de_leitor_entra_mas_nao_edita(): void
    {
        $owner = User::factory()->create();
        $trip = $this->tripOf($owner);
        $this->actingAs($owner)->post(route('invites.store', $trip), ['role' => 'viewer', 'days' => '7'])->assertRedirect();
        $token = TripInvite::firstOrFail()->token;
        $this->assertSame(14, strlen($token));

        $guest = User::factory()->create();
        $this->actingAs($guest)->post(route('invite.accept', $token))->assertRedirect(route('home'));
        $this->assertSame('viewer', $guest->fresh()->roleIn($trip));   // fresh: o papel é lido da lista de viagens já carregada
        $this->actingAs($guest)->post(route('items.store', $trip), ['name' => 'X', 'kind' => 'place', 'cur' => 'BRL'])->assertForbidden();
    }

    public function test_convite_revogado_ou_vencido_nao_funciona(): void
    {
        $trip = $this->tripOf(User::factory()->create());
        $old = $trip->invites()->create(['token' => TripInvite::newToken(), 'role' => 'editor', 'expires_at' => now()->subMinute()]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('invite.accept', $old->token))->assertNotFound();
        $this->assertNull($user->fresh()->roleIn($trip));
    }
}
