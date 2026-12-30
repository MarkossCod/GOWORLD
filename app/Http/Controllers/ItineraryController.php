<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Roteiro (calendário): os cards da viagem distribuídos pelos dias e horários. */
class ItineraryController extends Controller
{
    public function index(Request $request)
    {
        $trip = $request->user()->currentTrip()?->load('items');

        return view('itinerary', [
            'trip' => $trip,
            'canEdit' => $trip && $request->user()->can('update', $trip),
            'items' => $trip ? $trip->items->map(fn (Item $i) => self::json($i, $trip->rate))->values() : [],
        ]);
    }

    /** Arrastar no calendário: grava dia e horário (ou tira do roteiro). */
    public function schedule(Request $request, Item $item)
    {
        $trip = $item->trip;
        $this->authorize('update', $trip);

        $data = $request->validate([
            'day' => ['nullable', 'integer', 'min:1', 'max:'.count($trip->days())],
            'time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
        ]);
        $data += ['day' => null, 'time' => null, 'end_time' => null];
        if (! $data['day']) {
            $data['time'] = $data['end_time'] = null;
        }
        if (! $data['time'] || ! $data['end_time'] || $data['end_time'] <= $data['time']) {
            $data['end_time'] = null;   // término só vale se for depois do início
        }
        $item->update($data);

        return response()->json(['item' => self::json($item->fresh(), $trip->rate)]);
    }

    /**
     * Versão para imprimir / salvar em PDF, com as opções escolhidas na janela "Exportar PDF".
     * ponytail: usa o "Salvar como PDF" do navegador; se precisar gerar o arquivo no servidor, trocar por dompdf.
     */
    public function pdf(Request $request)
    {
        $trip = $request->user()->currentTrip()?->load('items');
        abort_unless($trip, 404);
        $this->authorize('view', $trip);

        $days = $trip->days();
        $opt = $request->validate([
            'from' => ['nullable', 'integer', 'min:1', 'max:'.count($days)],
            'to' => ['nullable', 'integer', 'min:1', 'max:'.count($days)],
            'layout' => ['nullable', 'in:flow,page'],
            'show' => ['array'],
            'show.*' => ['in:cover,time,city,cost,notes,links,status,free,unscheduled,totals'],
            'kinds' => ['array'],
            'kinds.*' => [Rule::in(array_keys(Item::KINDS))],
            'tier' => ['nullable', 'string', 'max:1'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $from = (int) ($opt['from'] ?? 1);
        $to = max($from, (int) ($opt['to'] ?? count($days)));
        $show = array_flip($opt['show'] ?? []);
        $kinds = $opt['kinds'] ?? [];
        $tier = $opt['tier'] ?? null;
        $q = mb_strtolower(trim($opt['q'] ?? ''));

        $items = $trip->items->filter(fn (Item $i) => (! $kinds || in_array($i->kind, $kinds, true))
            && ($tier === null || $tier === '*' || $i->tier === ($tier === '-' ? '' : $tier))
            && ($q === '' || str_contains(mb_strtolower($i->name.' '.$i->city.' '.$i->notes), $q)));
        $byTime = fn ($a, $b) => strcmp((string) $a->time, (string) $b->time) ?: strcmp($a->name, $b->name);

        $schedule = [];
        foreach (range($from, $to) as $n) {
            $list = $items->where('day', $n)->sort($byTime)->values();
            if ($list->isEmpty() && ! isset($show['free'])) {
                continue;
            }
            $schedule[$n] = ['date' => $days[$n], 'items' => $list, 'cities' => $list->pluck('city')->filter()->unique()->values()];
        }

        return view('itinerary-pdf', [
            'trip' => $trip,
            'schedule' => $schedule,
            'unscheduled' => isset($show['unscheduled']) ? $items->whereNull('day')->sortBy('name')->values() : collect(),
            'show' => $show,
            'layout' => $opt['layout'] ?? 'flow',
            'range' => [$from, $to, count($days)],
            'filtered' => $kinds || ($tier !== null && $tier !== '*') || $q !== '',
        ]);
    }

    /** Mesmo formato usado no formulário do card. */
    public static function json(Item $i, ?float $rate): array
    {
        $hhmm = fn ($t) => $t ? substr($t, 0, 5) : null;

        return [
            'id' => $i->id, 'name' => $i->name, 'kind' => $i->kind, 'tier' => $i->tier, 'city' => $i->city,
            'day' => $i->day, 'time' => $hhmm($i->time), 'end_time' => $hhmm($i->end_time),
            'cost' => $i->cost, 'cur' => $i->cur, 'brl' => round($i->costBrl($rate), 2), 'ok' => $i->ok,
            'link' => $i->link, 'buy' => $i->buy, 'onsite' => $i->onsite, 'notes' => $i->notes,
        ];
    }
}
