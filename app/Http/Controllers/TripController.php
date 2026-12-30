<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Support\Countries;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TripController extends Controller
{
    public function store(Request $request)
    {
        $trip = Trip::create($this->validated($request) + ['owner_id' => $request->user()->id]);
        $trip->users()->attach($request->user()->id, ['role' => 'owner']);
        session(['trip_id' => $trip->id]);   // a nova viagem vira a atual

        return back()->with('ok', 'Viagem criada.');
    }

    public function update(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);
        $trip->update($this->validated($request));

        return back()->with('ok', 'Viagem atualizada.');
    }

    /** Dono apaga tudo; participante só sai da viagem. */
    public function destroy(Request $request, Trip $trip)
    {
        $this->authorize('view', $trip);

        if ($request->user()->can('delete', $trip)) {
            $trip->delete();   // cards, depósitos e participantes caem em cascata
            $msg = 'Viagem excluída.';
        } else {
            $trip->users()->detach($request->user()->id);
            $msg = 'Você saiu da viagem.';
        }
        session()->forget('trip_id');

        return redirect()->route('home')->with('ok', $msg);
    }

    public function open(Trip $trip)
    {
        $this->authorize('view', $trip);
        session(['trip_id' => $trip->id]);

        return back();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'country' => ['required', Rule::in(array_keys(Countries::ALL))],
            'name' => ['nullable', 'string', 'max:80'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', ...($request->filled('start_date') ? ['after_or_equal:start_date'] : [])],
            'people' => ['required', 'integer', 'min:1', 'max:50'],
            'reserve' => ['required', 'numeric', 'min:0', 'max:100'],
            'rate' => ['nullable', 'numeric', 'gt:0', 'max:100000'],
            'goal' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
        ], [
            'end_date.after_or_equal' => 'A volta precisa ser depois da ida.',
        ], [
            'country' => 'país', 'start_date' => 'ida', 'end_date' => 'volta', 'people' => 'viajantes',
            'reserve' => 'reserva', 'rate' => 'câmbio', 'goal' => 'meta',
        ]);

        $data['cur_code'] = Countries::currency($data['country']);   // moeda vem do país
        if ($data['cur_code'] === 'BRL') {
            $data['rate'] = null;
        }

        return $data;
    }
}
