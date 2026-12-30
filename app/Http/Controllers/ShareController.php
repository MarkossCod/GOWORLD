<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Models\TripInvite;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Compartilhar viagem: o dono cria/revoga convites e remove participantes; quem recebe o link entra. */
class ShareController extends Controller
{
    public function store(Request $request, Trip $trip)
    {
        $this->authorize('delete', $trip);   // só o dono convida
        $data = $request->validate([
            'role' => ['required', Rule::in(['editor', 'viewer'])],
            'days' => ['required', Rule::in(['1', '7', '30', '0'])],
        ]);
        $trip->invites()->create([
            'token' => TripInvite::newToken(),
            'role' => $data['role'],
            'expires_at' => $data['days'] === '0' ? null : now()->addDays((int) $data['days']),
            'created_by' => $request->user()->id,
        ]);

        return back()->with(['ok' => 'Convite criado.', 'share' => true]);
    }

    public function revoke(TripInvite $invite)
    {
        $this->authorize('delete', $invite->trip);
        $invite->delete();

        return back()->with(['ok' => 'Convite revogado: o link deixou de funcionar.', 'share' => true]);
    }

    public function removeMember(Trip $trip, User $user)
    {
        $this->authorize('delete', $trip);
        abort_if($user->roleIn($trip) === 'owner', 422);
        $trip->users()->detach($user->id);

        return back()->with(['ok' => $user->name.' saiu da viagem.', 'share' => true]);
    }

    /** "Entrar com convite": aceita o link colado ou o código e leva para a página do convite. */
    public function find(Request $request)
    {
        $token = TripInvite::parse($request->input('codigo'));
        if (! $token) {
            return back()->with(['err' => 'Esse código não parece válido. Confira e cole de novo.', 'join' => true]);
        }

        return redirect()->route('invite.show', $token);
    }

    /** Resumo da viagem antes de confirmar. Código inválido, vencido ou revogado dá a mesma mensagem. */
    public function show(Request $request, string $token)
    {
        $invite = $this->valid($token);
        $member = $invite && $request->user()->roleIn($invite->trip) !== null;

        return view('invite', ['invite' => $invite, 'member' => $member]);
    }

    public function accept(Request $request, string $token)
    {
        $invite = $this->valid($token);
        abort_unless($invite, 404);
        $trip = $invite->trip;

        if ($request->user()->roleIn($trip) === null) {
            $trip->users()->attach($request->user()->id, ['role' => $invite->role]);
        }
        session(['trip_id' => $trip->id]);

        return redirect()->route('home')->with('ok', 'Você entrou na viagem '.$trip->title().'.');
    }

    private function valid(string $token): ?TripInvite
    {
        $t = TripInvite::parse($token);
        $invite = $t ? TripInvite::with('trip')->where('token', $t)->first() : null;

        return $invite && ! $invite->expired() ? $invite : null;
    }
}
