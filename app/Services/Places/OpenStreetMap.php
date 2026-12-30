<?php

namespace App\Services\Places;

use App\Support\SafeUrl;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Restaurantes, cafés, bares e hospedagens reais do OpenStreetMap (API Overpass, sem chave).
 * Os dados são abertos (ODbL): quem mostra precisa creditar "© colaboradores do OpenStreetMap".
 * O servidor público pede uso moderado, por isso cada busca fica em cache por 7 dias.
 * O OSM não tem preço nem disponibilidade: hospedagem leva o botão "Ver preços" (Links::stay).
 */
class OpenStreetMap
{
    public const FOOD = ['restaurant' => 'Restaurante', 'cafe' => 'Café', 'bar' => 'Bar', 'pub' => 'Pub', 'fast_food' => 'Lanchonete', 'ice_cream' => 'Sorveteria'];

    public const STAYS = ['hotel' => 'Hotel', 'hostel' => 'Albergue', 'guest_house' => 'Pousada', 'apartment' => 'Apartamento', 'motel' => 'Motel'];

    /** Lugares para comer num raio (metros), os mais completos no OSM primeiro. */
    public function food(float $lat, float $lon, int $radius = 2500): array
    {
        return $this->search('amenity', self::FOOD, $lat, $lon, $radius);
    }

    /** Hospedagens num raio (metros), as mais completas no OSM primeiro. */
    public function stays(float $lat, float $lon, int $radius = 3000): array
    {
        return $this->search('tourism', self::STAYS, $lat, $lon, $radius);
    }

    private function search(string $tag, array $types, float $lat, float $lon, int $radius): array
    {
        $lat = round($lat, 4);
        $lon = round($lon, 4);
        $key = "osm:$tag:$lat,$lon,$radius";

        return Cache::remember($key, now()->addDays(7), function () use ($tag, $types, $lat, $lon, $radius) {
            $re = implode('|', array_keys($types));
            $query = "[out:json][timeout:25];nwr[\"$tag\"~\"^($re)$\"][\"name\"](around:$radius,$lat,$lon);out center tags 400;";

            try {
                $res = Http::timeout(30)->asForm()
                    ->withHeaders(['User-Agent' => 'GoWorld/1.0 (planejador de viagens)'])
                    ->post(config('services.osm.overpass'), ['data' => $query]);
            } catch (\Illuminate\Http\Client\ConnectionException) {
                throw new PlacesException('unavailable');
            }
            if (in_array($res->status(), [429, 504], true)) {   // servidor público ocupado
                throw new PlacesException('rate_limited');
            }
            if ($res->failed()) {
                Log::warning('Overpass falhou', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
                throw new PlacesException('unavailable');
            }

            return collect($res->json('elements') ?? [])
                ->map(fn ($e) => self::place($e, $tag, $types))
                ->filter()
                ->unique(fn ($p) => mb_strtolower($p['name']))
                ->sortByDesc('quality')
                ->values()->all();
        });
    }

    /** Converte um elemento do OSM no formato do GoWorld. Links só https (SafeUrl). */
    public static function place(array $e, string $tag, array $types): ?array
    {
        $t = $e['tags'] ?? [];
        $name = trim($t['name:pt'] ?? $t['name'] ?? '');
        $type = $t[$tag] ?? '';
        $lat = $e['lat'] ?? $e['center']['lat'] ?? null;
        $lon = $e['lon'] ?? $e['center']['lon'] ?? null;
        if ($name === '' || ! isset($types[$type]) || $lat === null) {
            return null;
        }
        $website = SafeUrl::check($t['website'] ?? $t['contact:website'] ?? '') ?: null;
        $address = trim(implode(', ', array_filter([trim(($t['addr:street'] ?? '').' '.($t['addr:housenumber'] ?? '')), $t['addr:city'] ?? null])));
        $cuisine = array_values(array_filter(array_map('trim', explode(';', $t['cuisine'] ?? ''))));

        return [
            'id' => ($e['type'] ?? 'node').'/'.($e['id'] ?? 0),
            'name' => mb_substr($name, 0, 120),
            'type' => $type,
            'label' => $types[$type],
            'cuisine' => $cuisine,
            'stars' => is_numeric($t['stars'] ?? null) ? (int) $t['stars'] : null,
            'website' => $website,
            'address' => $address ?: null,
            'hours' => $t['opening_hours'] ?? null,
            'lat' => (float) $lat,
            'lon' => (float) $lon,
            'osm' => 'https://www.openstreetmap.org/'.($e['type'] ?? 'node').'/'.($e['id'] ?? 0),
            // quanto mais completo o cadastro no OSM, mais chance de ser um lugar conhecido e ativo
            'quality' => count(array_filter([$website, $cuisine, $t['opening_hours'] ?? null, $t['wikidata'] ?? null, $t['phone'] ?? $t['contact:phone'] ?? null, $t['stars'] ?? null, $address])),
        ];
    }
}
