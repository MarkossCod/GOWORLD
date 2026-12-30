<?php

namespace App\Services\Places;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Lugares reais da OpenTripMap (dados do OpenStreetMap, Wikidata e Wikipédia, licença ODbL).
 * Plano grátis: uso não comercial, 5.000 pedidos/dia, 10 por segundo. Por isso tudo fica em cache:
 * a mesma cidade não gasta pedidos de novo durante alguns dias.
 * A API só responde em inglês ou russo; a tradução das dicas fica para a etapa da IA.
 */
class OpenTripMap
{
    private const BASE = 'https://api.opentripmap.com/0.1/en/places';

    /** Centro da cidade: ['name', 'lat', 'lon', 'country']. */
    public function city(string $name, string $country): array
    {
        $key = 'otm:city:'.mb_strtolower($country.':'.trim($name));

        return Cache::remember($key, now()->addDays(30), function () use ($name, $country) {
            $r = $this->get('/geoname', ['name' => $name, 'country' => strtolower($country)]);
            if (($r['status'] ?? '') !== 'OK' || ! isset($r['lat'], $r['lon'])) {
                throw new PlacesException('not_found');
            }

            return ['name' => $r['name'] ?? $name, 'lat' => (float) $r['lat'], 'lon' => (float) $r['lon'], 'country' => $r['country'] ?? $country];
        });
    }

    /**
     * Lugares num raio em volta do ponto, já ordenados pela nota da OpenTripMap (rate 1 a 3, "h" = patrimônio).
     * Cada um: ['xid', 'name', 'kinds' => [...], 'rate', 'lat', 'lon', 'dist', 'wikidata'].
     * A API entrega no máximo 500, do centro para fora: em cidade densa a lista acaba perto do centro.
     */
    public function around(float $lat, float $lon, array $kinds, int $radius = 8000, int $limit = 500, string $rate = '2'): array
    {
        $kinds = implode(',', $kinds);
        $key = 'otm:around2:'.md5("$lat,$lon,$kinds,$radius,$limit,$rate");

        return Cache::remember($key, now()->addDays(7), function () use ($lat, $lon, $kinds, $radius, $limit, $rate) {
            $list = $this->get('/radius', [
                'lat' => $lat, 'lon' => $lon, 'radius' => $radius, 'kinds' => $kinds,
                'rate' => $rate, 'format' => 'json', 'limit' => $limit,   // nota mínima: 2 tira o que quase ninguém visita; 3 = só os principais
            ]);

            return collect(is_array($list) ? $list : [])
                ->filter(fn ($p) => trim($p['name'] ?? '') !== '' && isset($p['xid']))
                ->map(fn ($p) => [
                    'xid' => (string) $p['xid'],
                    'name' => trim($p['name']),
                    'kinds' => explode(',', $p['kinds'] ?? ''),
                    'rate' => (string) ($p['rate'] ?? ''),
                    'lat' => (float) ($p['point']['lat'] ?? 0),
                    'lon' => (float) ($p['point']['lon'] ?? 0),
                    'dist' => (float) ($p['dist'] ?? 0),
                    'wikidata' => $p['wikidata'] ?? null,
                ])
                ->unique('name')
                ->sortByDesc(fn ($p) => self::score($p['rate']))
                ->values()->all();
        });
    }

    /** Detalhes de um lugar: descrição da Wikipédia, site, foto, endereço. */
    public function details(string $xid): array
    {
        return Cache::remember('otm:xid:'.$xid, now()->addDays(30), function () use ($xid) {
            usleep(120_000);   // ponytail: pausa simples para não passar de 10 pedidos/s; fila se o uso crescer
            $p = $this->get('/xid/'.rawurlencode($xid));
            $addr = $p['address'] ?? [];

            return [
                'xid' => $xid,
                'name' => trim($p['name'] ?? ''),
                'text' => trim(strip_tags($p['wikipedia_extracts']['text'] ?? $p['info']['descr'] ?? '')),
                'url' => $p['url'] ?? null,
                'wikipedia' => $p['wikipedia'] ?? null,
                'image' => $p['preview']['source'] ?? null,
                'city' => $addr['city'] ?? $addr['town'] ?? $addr['village'] ?? null,
                'otm' => $p['otm'] ?? null,
            ];
        });
    }

    /** "3h" (patrimônio, muito famoso) vale mais que "3", que vale mais que "2"... */
    public static function score(string $rate): float
    {
        return (float) $rate + (str_contains($rate, 'h') ? 0.5 : 0);
    }

    private function get(string $path, array $query = []): mixed
    {
        $key = config('services.opentripmap.key');
        if (! $key) {
            throw new PlacesException('no_key');
        }

        try {
            $res = Http::timeout(15)->retry(1, 500, throw: false)
                ->get(self::BASE.$path, $query + ['apikey' => $key]);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            throw new PlacesException('unavailable');
        }

        if ($res->status() === 429) {
            throw new PlacesException('rate_limited');
        }
        if ($res->status() === 404) {
            throw new PlacesException('not_found');
        }
        if ($res->failed()) {
            // o corpo da resposta nunca leva a chave; a URL sim, por isso não registramos a URL
            Log::warning('OpenTripMap falhou', ['path' => $path, 'status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
            throw new PlacesException('unavailable');
        }

        return $res->json();
    }
}
