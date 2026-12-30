<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Models\Item;
use App\Models\Trip;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Cofrinho: meta, depósitos e para onde vai o dinheiro (regras do item 7). */
class SavingsController extends Controller
{
    public function index(Request $request)
    {
        $trip = $request->user()->currentTrip()?->load('items', 'deposits');
        if (! $trip) {
            return view('savings', ['trip' => null]);
        }

        $m = $trip->money();
        $today = CarbonImmutable::today();
        $start = $trip->start_date;
        // meses do mês atual até o mês da ida (mínimo 1)
        $months = $start ? max(1, ($start->year - $today->year) * 12 + $start->month - $today->month) : null;

        // para onde vai o dinheiro: soma por tipo de card + reserva (quando a meta é calculada)
        $split = [];
        foreach ($trip->items as $i) {
            $split[$i->kind] = ($split[$i->kind] ?? 0) + $i->costBrl($trip->rate);
        }
        if (! $trip->goal && $m['est'] > 0 && $trip->reserve > 0) {
            $split['_reserve'] = $m['est'] * $trip->reserve / 100;
        }
        arsort($split);
        $split = array_filter($split);

        return view('savings', [
            'trip' => $trip,
            'm' => $m,
            'months' => $months,
            'perMonth' => $months ? $m['rest'] / $months : null,
            'perPerson' => $m['goal'] / max(1, $trip->people),
            'thisMonth' => (float) $trip->deposits->filter(fn ($d) => $d->date->format('Y-m') === $today->format('Y-m'))->sum('amount'),
            'split' => $split,
            'missingRate' => ! $trip->rate && $trip->cur_code !== 'BRL' && $trip->items->contains('cur', 'LOCAL'),
            'canEdit' => $request->user()->can('update', $trip),
        ]);
    }

    public function store(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'date' => ['required', 'date'],
            'who' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:120'],
        ], [], ['amount' => 'valor', 'date' => 'data', 'who' => 'quem guardou', 'note' => 'observação']);

        $trip->deposits()->create($data + ['user_id' => $request->user()->id]);

        return back()->with('ok', 'Depósito guardado no cofrinho.');
    }

    public function destroy(Deposit $deposit)
    {
        $this->authorize('update', $deposit->trip);
        $deposit->delete();

        return back()->with('ok', 'Depósito apagado.');
    }
}
