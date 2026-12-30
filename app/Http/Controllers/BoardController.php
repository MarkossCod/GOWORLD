<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Trip;
use App\Support\SafeUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Quadro (Kanban): cards da viagem atual, por prioridade. */
class BoardController extends Controller
{
    public function index(Request $request)
    {
        $trip = $request->user()->currentTrip()?->load('items');

        return view('board', [
            'trip' => $trip,
            'canEdit' => $trip && $request->user()->can('update', $trip),
        ]);
    }

    public function store(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);
        $data = $this->validated($request, $trip);
        $data['position'] = (int) $trip->items()->where('tier', $data['tier'])->max('position') + 1;
        $trip->items()->create($data);

        return back()->with('ok', 'Card criado.');
    }

    public function update(Request $request, Item $item)
    {
        $this->authorize('update', $item->trip);
        $item->update($this->validated($request, $item->trip));

        return back()->with('ok', 'Card salvo.');
    }

    public function destroy(Item $item)
    {
        $this->authorize('update', $item->trip);
        $item->delete();

        return back()->with('ok', 'Card excluído.');
    }

    /** Arrastar: grava a coluna (tier) e a ordem dos cards dessa coluna. */
    public function reorder(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);
        $data = $request->validate([
            'tier' => ['present', 'nullable', Rule::in(array_keys(Item::TIERS))],
            'ids' => ['present', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ]);
        $tier = $data['tier'] ?? '';

        DB::transaction(function () use ($trip, $data, $tier) {
            foreach ($data['ids'] as $pos => $id) {
                // where trip_id: ninguém move card de outra viagem
                $trip->items()->whereKey($id)->update(['tier' => $tier, 'position' => $pos]);
            }
        });

        return response()->json(['ok' => true]);
    }

    private function validated(Request $request, Trip $trip): array
    {
        $request->merge(['tier' => (string) $request->input('tier', '')]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::in(array_keys(Item::KINDS))],
            'tier' => ['present', 'nullable', Rule::in(array_keys(Item::TIERS))],
            'city' => ['nullable', 'string', 'max:60'],
            'day' => ['nullable', 'integer', 'min:1', 'max:'.max(1, count($trip->days()))],
            'time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'cur' => ['required', Rule::in(['BRL', 'LOCAL'])],
            'ok' => ['boolean'],
            'link' => ['nullable', 'string', 'max:2000'],
            'buy' => ['nullable', 'string', 'max:2000'],
            'onsite' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'name' => 'nome', 'kind' => 'tipo', 'tier' => 'prioridade', 'city' => 'cidade', 'day' => 'dia',
            'time' => 'início', 'end_time' => 'término', 'cost' => 'valor', 'link' => 'saiba mais', 'buy' => 'compra/reserva', 'notes' => 'notas',
        ]);

        $data['tier'] ??= '';
        $data['ok'] = $request->boolean('ok');
        $data['onsite'] = $request->boolean('onsite');
        // término só vale se for depois do início
        if (! $data['time'] || ! $data['end_time'] || $data['end_time'] <= $data['time']) {
            $data['end_time'] = null;
        }
        // links passam pela mesma validação do protótipo; o recusado é descartado
        foreach (['link', 'buy'] as $f) {
            $data[$f] = SafeUrl::check($data[$f] ?? '') ?: null;
        }

        return $data;
    }
}
