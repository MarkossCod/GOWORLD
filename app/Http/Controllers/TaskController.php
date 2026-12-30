<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Support\Phases;
use Illuminate\Http\Request;

/** Tarefas até o embarque: checklist por fase, gravado em trips.done. */
class TaskController extends Controller
{
    public function index(Request $request)
    {
        $trip = $request->user()->currentTrip();

        return view('tasks', [
            'trip' => $trip,
            'phases' => $trip?->phases() ?? [],
            'canEdit' => $trip && $request->user()->can('update', $trip),
        ]);
    }

    public function toggle(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);

        // só aceita chaves que existem na lista fixa ("fase-índice")
        $keys = collect(Phases::LIST)->flatMap(fn ($p, $i) => array_map(fn ($j) => "$i-$j", array_keys($p[2])))->all();
        $data = $request->validate([
            'key' => ['required', 'string', 'in:'.implode(',', $keys)],
            'done' => ['required', 'boolean'],
        ]);

        $done = $trip->done ?? [];
        if ($data['done']) {
            $done[$data['key']] = true;
        } else {
            unset($done[$data['key']]);
        }
        $trip->forceFill(['done' => $done])->save();

        return response()->json(['ok' => true, 'done' => count($done)]);
    }
}
