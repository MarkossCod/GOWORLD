<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Trip;
use App\Services\Ai\AiException;
use App\Services\Places\PlacesException;
use App\Services\Places\WorldPlanner;
use App\Services\SuggestionService;
use App\Support\SafeUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Chat do World: pede sugestões à IA escolhida e transforma as marcadas em cards (coluna Ideias). */
class SuggestionController extends Controller
{
    public function store(Request $request, Trip $trip, SuggestionService $svc, WorldPlanner $world)
    {
        $this->authorize('update', $trip);   // só quem edita a viagem
        set_time_limit(120);                  // cidade nova: busca e mede a fama dos lugares (10 a 40 s na 1ª vez)

        $in = $request->validate([
            'provider' => ['required', Rule::in(['world', ...array_keys(SuggestionService::PROVIDERS)])],
            'kinds' => ['required', 'array', 'min:1'],
            'kinds.*' => [Rule::in(array_keys(Item::KINDS))],
            'interests' => ['array', 'max:12'],
            'interests.*' => ['string', 'max:40'],
            'cities' => ['nullable', 'string', 'max:200'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'per' => ['required', 'in:total,pessoa'],
            'focus' => ['required', 'in:economizar,equilibrado,experiências'],
            'pace' => ['required', 'in:tranquilo,moderado,intenso'],
            'count' => ['required', 'integer', 'min:1', 'max:12'],
        ]);
        $in['interests'] ??= [];
        $in['cities'] ??= '';
        $in['budget'] = (float) ($in['budget'] ?? 0);

        // World com dados reais (OpenTripMap + OpenStreetMap + Wikidata): o padrão
        if ($in['provider'] === 'world') {
            if (trim($in['cities']) === '') {
                return response()->json(['message' => 'Me diga pelo menos uma cidade para eu procurar lugares reais.', 'code' => 'no_city'], 422);
            }
            try {
                $s = $world->suggest($in, [
                    'country' => $trip->country,
                    'countryName' => $trip->countryName(),
                    'people' => (int) $trip->people,
                    'nights' => max(1, (int) $trip->nights()),
                    'start' => $trip->start_date?->toDateString(),
                    'end' => $trip->end_date?->toDateString(),
                ], $trip->items()->pluck('name')->all());

                return response()->json(['suggestions' => $s, 'source' => 'world']);
            } catch (PlacesException $e) {
                $msg = [
                    'no_key' => 'Ainda não consigo buscar lugares reais (falta a chave da OpenTripMap no .env).',
                    'not_found' => 'Não achei essa cidade. Confira o nome e tente de novo (ex.: "Paris, Lyon").',
                    'rate_limited' => 'As fontes de lugares estão ocupadas agora. Tente daqui a um minuto.',
                    'unavailable' => 'As fontes de lugares não responderam agora. Tente de novo.',
                ][$e->reason] ?? 'Não deu para sugerir agora.';

                return response()->json(['message' => $msg, 'code' => $e->reason], $e->reason === 'not_found' ? 422 : 503);
            }
        }

        // IA (Gemini/ChatGPT): só se não houver a chave da OpenTripMap
        try {
            return response()->json(['suggestions' => $svc->suggest($trip, $in), 'source' => 'ai']);
        } catch (AiException $e) {
            $name = SuggestionService::PROVIDERS[$in['provider']][0];
            $msg = [
                'no_key' => "O $name ainda não está configurado (falta a chave no .env).",
                'rate_limited' => "O $name recebeu pedidos demais agora. Tente daqui a pouco.",
                'unavailable' => "O $name não respondeu agora. Tente de novo.",
                'bad_response' => 'Não deu para entender a resposta da IA. Tente de novo.',
            ][$e->reason] ?? 'Não deu para sugerir agora.';

            return response()->json(['message' => $msg, 'code' => $e->reason], match ($e->reason) {
                'rate_limited' => 429, 'no_key' => 503, default => 502,
            });
        }
    }

    /** As sugestões marcadas viram cards em Ideias. Links validados de novo (o navegador pode ter sido alterado). */
    public function save(Request $request, Trip $trip)
    {
        $this->authorize('update', $trip);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:12'],
            'items.*.name' => ['required', 'string', 'max:120'],
            'items.*.kind' => ['required', Rule::in(array_keys(Item::KINDS))],
            'items.*.city' => ['nullable', 'string', 'max:60'],
            'items.*.cost' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'items.*.notes' => ['nullable', 'string', 'max:300'],
            'items.*.link' => ['nullable', 'string', 'max:2000'],
            'items.*.buy' => ['nullable', 'string', 'max:2000'],
            'items.*.onsite' => ['boolean'],
            'items.*.buy_note' => ['nullable', 'string', 'max:160'],
        ]);

        DB::transaction(function () use ($trip, $data) {
            $pos = (int) $trip->items()->where('tier', '')->max('position');
            foreach ($data['items'] as $x) {
                $trip->items()->create([
                    'name' => $x['name'],
                    'kind' => $x['kind'],
                    'tier' => '',
                    'position' => ++$pos,
                    'city' => $x['city'] ?? null,
                    'cost' => $x['cost'] ?? null,
                    'cur' => 'BRL',
                    'notes' => $x['notes'] ?? null,
                    'link' => SafeUrl::check($x['link'] ?? '') ?: null,
                    'buy' => SafeUrl::check($x['buy'] ?? '') ?: null,
                    'onsite' => (bool) ($x['onsite'] ?? false),
                    'buy_note' => $x['buy_note'] ?? null,
                ]);
            }
        });

        return response()->json(['ok' => true, 'count' => count($data['items'])]);
    }
}
