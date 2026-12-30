<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Trip;
use App\Services\Ai\AiException;
use App\Services\Ai\AiProvider;
use App\Services\Ai\GeminiProvider;
use App\Services\Ai\OpenAiProvider;
use App\Support\SafeUrl;

/** Sugestões do World: monta o pedido, chama a IA escolhida e limpa a resposta. */
class SuggestionService
{
    public const PROVIDERS = [
        'gemini' => ['Gemini', GeminiProvider::class],
        'openai' => ['ChatGPT', OpenAiProvider::class],
    ];

    /** Quais IAs têm chave no .env (o navegador só recebe sim/não, nunca a chave). */
    public static function available(): array
    {
        return array_map(fn ($p) => (bool) config("services.$p.key"), array_combine(array_keys(self::PROVIDERS), array_keys(self::PROVIDERS)));
    }

    public function suggest(Trip $trip, array $in): array
    {
        /** @var AiProvider $ai */
        $ai = app(self::PROVIDERS[$in['provider']][1]);
        $result = $ai->ask($this->prompt($trip, $in), (bool) config('services.ai.web_search'));

        $list = self::extractJson($result->text);
        if (! is_array($list)) {
            throw new AiException('bad_response');
        }

        $hosts = collect($result->sources)
            ->flatMap(fn ($s) => [self::bareHost($s['url']), self::bareHost('https://'.$s['title'])])
            ->filter()->unique()->all();

        return collect($list)->take((int) $in['count'])
            ->map(fn ($x) => self::clean($x, $trip->countryName(), (int) $trip->people, $in['kinds'], $hosts))
            ->filter()->values()->all();
    }

    /** Só dados da viagem e preferências: nada pessoal (nome, e-mail...) vai para a IA. */
    private function prompt(Trip $trip, array $in): string
    {
        $country = $trip->countryName();
        $cities = $in['cities'] ?: $country;
        $budget = $in['budget'] > 0
            ? 'Orçamento '.($in['per'] === 'pessoa' ? 'por pessoa' : 'total').": R$ {$in['budget']}. Não ultrapasse esse valor somando tudo."
            : 'Sem orçamento definido.';
        $kinds = implode(', ', $in['kinds']);
        $ints = implode(', ', $in['interests']) ?: 'variados';
        $dates = $trip->start_date
            ? 'de '.$trip->start_date->format('d/m/Y').($trip->end_date ? ' a '.$trip->end_date->format('d/m/Y') : '')
            : 'datas ainda não definidas';

        return <<<TXT
Você é um planejador de viagens. Sugira {$in['count']} itens para uma viagem a {$country}
(cidades: {$cities}), {$dates}, para {$trip->people} pessoa(s).
Tipos desejados (use exatamente estes códigos): {$kinds}.
Códigos: place=lugar, tour=passeio, hotel=hospedagem, food=comida, move=transporte, shop=compras, other=outro.
Interesses: {$ints}. Foco do gasto: {$in['focus']}. Ritmo: {$in['pace']}.
{$budget}

Para cada item, use links reais encontrados na pesquisa:
- info_url: página oficial ou de informação do lugar (obrigatório, https).
- buy: "online" se compra/reserva pela internet, "local" se paga no local, "gratis" se é grátis.
- buy_url: link de compra/reserva (obrigatório quando buy = "online").
- buy_note: dica curta sobre a compra (opcional).

Responda SOMENTE com um array JSON, sem texto antes ou depois, no formato:
[{"name":"","kind":"place","city":"","cost_brl":0,"notes":"","info_url":"","buy":"online","buy_url":"","buy_note":""}]
cost_brl = custo estimado total em reais para o grupo. notes = 1 frase em português.
TXT;
    }

    /** Aceita JSON puro ou dentro de ```json ... ```. */
    public static function extractJson(string $text): mixed
    {
        if (preg_match('/```(?:json)?\s*(.*?)```/s', $text, $m)) {
            $text = $m[1];
        }
        $start = strpos($text, '[');
        $end = strrpos($text, ']');
        if ($start === false || $end === false) {
            return null;
        }

        return json_decode(substr($text, $start, $end - $start + 1), true);
    }

    /** Tudo que volta da IA é conferido: tipo permitido, tamanhos, custo >= 0, links https sem IP. */
    public static function clean(mixed $x, string $country, int $people, array $kinds, array $hosts): ?array
    {
        if (! is_array($x)) {
            return null;
        }
        $name = mb_substr(trim((string) ($x['name'] ?? '')), 0, 120);
        if ($name === '') {
            return null;
        }
        $city = mb_substr(trim((string) ($x['city'] ?? '')), 0, 60);
        $kind = isset(Item::KINDS[$x['kind'] ?? '']) ? $x['kind'] : $kinds[0];
        $cost = min(100000000, max(0, (float) ($x['cost_brl'] ?? 0)));
        $buy = in_array($x['buy'] ?? '', ['online', 'local', 'gratis'], true) ? $x['buy'] : 'online';
        $where = implode(', ', array_filter([$name, $city, $country]));

        $info = SafeUrl::check($x['info_url'] ?? '');
        $infoChecked = $info && in_array(self::bareHost($info), $hosts, true);
        if (! $info) {
            $info = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($where);
        }

        $buyUrl = $buy === 'online' ? SafeUrl::check($x['buy_url'] ?? '') : '';
        $buyChecked = $buyUrl && in_array(self::bareHost($buyUrl), $hosts, true);
        if ($buy === 'online' && ! $buyUrl) {
            $q = rawurlencode(implode(', ', array_filter([$city, $country])));
            $buyUrl = $kind === 'hotel'
                ? 'https://www.booking.com/searchresults.pt-br.html?ss='.rawurlencode($name.', ').$q.'&group_adults='.max(1, $people)
                : 'https://www.getyourguide.com.br/s/?q='.rawurlencode($name.' ').$q;
        }

        return [
            'name' => $name,
            'kind' => $kind,
            'city' => $city,
            'cost' => round($cost, 2),
            'notes' => mb_substr(trim((string) ($x['notes'] ?? '')), 0, 300),
            'link' => $info,
            'buy' => $buyUrl,
            'free' => $buy === 'gratis',
            'onsite' => $buy === 'local',
            'buy_note' => mb_substr(trim((string) ($x['buy_note'] ?? '')), 0, 160),
            'checked' => $infoChecked || $buyChecked,   // "Link conferido na pesquisa"
        ];
    }

    private static function bareHost(string $u): string
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url($u, PHP_URL_HOST)));
    }
}
