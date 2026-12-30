<?php

namespace App\Services\Places;

use App\Support\Links;
use App\Support\SafeUrl;

/**
 * O "cérebro" do World, sem IA: junta lugares reais da OpenTripMap (atrações) e do OpenStreetMap
 * (comida e hospedagem), tira repetidos e lixo, pontua pelos interesses e escolhe com variedade.
 * Devolve cards no mesmo formato das sugestões da IA (name, kind, city, cost, notes, link, buy...).
 */
class WorldPlanner
{
    /** Interesse do chat => categorias da OpenTripMap. */
    public const INTERESTS = [
        'História' => ['castles', 'fortifications', 'palaces', 'monuments', 'triumphal_archs', 'amphitheatres', 'archaeology', 'history_museums', 'historic_districts'],
        'Arte e museus' => ['museums', 'art_galleries', 'opera_houses', 'sculptures'],
        'Natureza' => ['gardens_and_parks', 'nature_reserves', 'national_parks', 'view_points', 'waterfalls', 'mountain_peaks'],
        'Vida noturna' => ['opera_houses', 'concert_halls', 'music_venues', 'other_theatres'],
        'Compras' => ['marketplaces', 'malls'],
        'Praia' => ['beaches'],
        'Aventura' => ['climbing', 'diving', 'surfing', 'kitesurfing', 'skiing', 'amusement_parks'],
        'Com crianças' => ['zoos', 'aquariums', 'amusement_parks', 'water_parks', 'children_museums', 'planetariums'],
        'Fotografia' => ['view_points', 'bridges', 'observation_towers', 'fountains', 'triumphal_archs'],
        'Arquitetura' => ['cathedrals', 'palaces', 'towers', 'skyscrapers', 'bridges', 'triumphal_archs', 'castles'],
        'Relax' => ['gardens_and_parks', 'thermal_baths', 'beaches'],
    ];

    /**
     * Tipo de card do GoWorld => categorias da OpenTripMap (comida e hospedagem vêm do OSM).
     * Categorias específicas de atração: "arquitetura histórica" e "religião" inteiras trariam milhares
     * de prédios tombados e a lista da API (máx. 500) acabaria a 1 km do centro.
     */
    private const KIND_OTM = [
        'place' => ['museums', 'cathedrals', 'monasteries', 'palaces', 'castles', 'monuments', 'triumphal_archs', 'amphitheatres',
            'towers', 'view_points', 'gardens_and_parks', 'fountains', 'bridges', 'historic_districts', 'beaches', 'nature_reserves', 'national_parks'],
        'tour' => ['opera_houses', 'concert_halls', 'other_theatres', 'amusement_parks', 'water_parks', 'zoos', 'aquariums', 'stadiums'],
        'shop' => ['marketplaces', 'malls'],
    ];

    /**
     * "O que é" (Wikidata P31) que não é passeio: pessoa, obra de arte, estátua, quadro, escultura,
     * personagem, evento, universidade, escola. Ex.: "Vênus de Milo" (escultura dentro do Louvre),
     * "Gérard de Nerval" (o escritor, ligado a um monumento).
     */
    public const NOT_PLACE_TYPES = ['Q5', 'Q838948', 'Q179700', 'Q860861', 'Q3305213', 'Q4502142', 'Q15632617', 'Q95074', 'Q1656682', 'Q3918', 'Q9842'];

    /** Nomes que não são passeio (universidade, escola, hospital...). */
    private const NOT_ATTRACTION = '/universit|école|ecole|school|college|lycée|lycee|liceo|hospital|hôpital|hopital|ospedale|ministère|ministry|prefecture|préfecture|gym\b/i';

    /** Nunca sugerir: estações, indústria, bancos, "não classificado", adulto, hospedagem (vem do OSM). */
    private const NOISE = ['railway_stations', 'industrial_facilities', 'unclassified_objects', 'banks', 'bank', 'atm', 'fuel',
        'transmitter_towers', 'water_towers', 'power_stations', 'factories', 'adult', 'accomodations', 'other_hotels', 'cemeteries', 'transport'];

    /** Grátis ver (igrejas, parques, praças, mirantes por fora...). */
    private const FREE = ['religion', 'cathedrals', 'monuments', 'historic_districts', 'triumphal_archs', 'gardens_and_parks', 'squares', 'fountains', 'view_points', 'natural', 'bridges', 'monuments_and_memorials', 'beaches', 'urban_environment', 'marketplaces', 'malls'];

    /** Redes de fast food: valem menos, a não ser no foco "economizar". */
    private const CHAINS = ["mcdonald's", 'burger king', 'kfc', 'subway', 'starbucks', "o'tacos", 'quick', 'domino', 'pizza hut', 'five guys', 'paul', 'costa coffee'];

    private const CUISINE = ['french' => 'francesa', 'italian' => 'italiana', 'pizza' => 'pizza', 'japanese' => 'japonesa', 'sushi' => 'sushi', 'chinese' => 'chinesa',
        'portuguese' => 'portuguesa', 'spanish' => 'espanhola', 'regional' => 'regional', 'seafood' => 'frutos do mar', 'vegetarian' => 'vegetariana', 'vegan' => 'vegana',
        'burger' => 'hambúrguer', 'coffee_shop' => 'café', 'cake' => 'doces', 'indian' => 'indiana', 'thai' => 'tailandesa', 'mexican' => 'mexicana',
        'lebanese' => 'libanesa', 'moroccan' => 'marroquina', 'greek' => 'grega', 'steak_house' => 'carnes', 'brazilian' => 'brasileira', 'crepe' => 'crepes'];

    private array $trip = [];

    private array $in = [];

    /** Resumos da Wikipédia em português das atrações escolhidas: [Qid => ['text', 'url']]. */
    private array $pt = [];

    public function __construct(private OpenTripMap $otm, private OpenStreetMap $osm, private Wikidata $wiki) {}

    /**
     * $in: kinds[], cities (texto, separado por vírgula), interests[], budget, per (total|pessoa), pace, focus, count.
     * $trip: country (código), countryName, people, nights, start, end.  $skip: nomes de cards que já existem.
     */
    public function suggest(array $in, array $trip, array $skip = []): array
    {
        $this->trip = $trip;
        $this->in = $in;
        $cities = array_slice(array_filter(array_map('trim', explode(',', $in['cities'] ?? ''))), 0, 3);
        if (! $cities) {
            throw new PlacesException('not_found');
        }
        $radius = ['tranquilo' => 3000, 'moderado' => 6000, 'intenso' => 10000][$in['pace']] ?? 6000;
        $wanted = collect($in['interests'] ?? [])->flatMap(fn ($i) => self::INTERESTS[$i] ?? [])->unique()->all();
        $skipKeys = array_map([self::class, 'key'], $skip);

        // 1) candidatos por tipo de card, de todas as cidades
        $buckets = [];
        foreach ($cities as $name) {
            $c = $this->otm->city($name, $trip['country']);
            foreach ($in['kinds'] as $kind) {
                $list = match ($kind) {
                    'food' => $this->food($this->osm->food($c['lat'], $c['lon'], min($radius, 3000)), $c, $in, $trip),
                    'hotel' => $this->stays($this->osm->stays($c['lat'], $c['lon'], min($radius, 4000)), $c, $trip),
                    'place', 'tour', 'shop' => $this->sights($kind, $c, $radius, $wanted, $in, $trip),
                    default => [],
                };
                $buckets[$kind] = [...($buckets[$kind] ?? []), ...$list];
            }
        }
        if (in_array('move', $in['kinds'], true) && count($cities) > 1) {
            $buckets['move'] = $this->moves($cities, $trip);
        }

        // 2a) tira o que não é passeio pelo Wikidata ("o que é"), olhando só os 30 melhores de cada tipo
        foreach (['place', 'tour'] as $kind) {
            if (empty($buckets[$kind])) {
                continue;
            }
            $top = collect($buckets[$kind])->sortByDesc('score')->take(30);
            $types = $this->wiki->types($top->pluck('wikidata')->filter()->all());
            $bad = $top->filter(fn ($p) => array_intersect($types[$p['wikidata'] ?? ''] ?? [], self::NOT_PLACE_TYPES))->pluck('xid')->all();
            $buckets[$kind] = array_values(array_filter($buckets[$kind], fn ($p) => ! in_array($p['xid'] ?? null, $bad, true)));
        }

        // 2) tira o que já está no quadro e os repetidos; ordena cada tipo pela nota
        $seen = [];
        foreach ($buckets as $kind => $list) {
            $buckets[$kind] = collect($list)
                ->reject(fn ($p) => self::onBoard($p['name'], $skipKeys))
                ->sortByDesc('score')
                ->filter(function ($p) use (&$seen) {
                    foreach ($seen as $s) {
                        if (self::same($p, $s)) {
                            return false;
                        }
                    }
                    $seen[] = $p;

                    return true;
                })
                ->values()->all();
            $buckets[$kind] = self::interleave($buckets[$kind]);   // alterna as cidades: Paris, Lyon, Paris, Lyon...
        }

        // 3) escolhe alternando os tipos (rodízio), com no máximo 1/3 da lista no mesmo grupo de categoria
        $count = (int) $in['count'];
        $capGroup = max(2, (int) ceil($count / 4));
        $spots = [];   // atrações já escolhidas: a próxima precisa ficar a mais de 350 m (espalha pelo mapa)
        $groups = [];
        $perKind = ['hotel' => 2 * count($cities)];   // hospedagem: até 2 opções por cidade
        $taken = [];
        $out = [];
        $spent = 0;
        $budget = ($in['budget'] ?? 0) > 0 ? $in['budget'] * (($in['per'] ?? 'total') === 'pessoa' ? $trip['people'] : 1) : INF;
        while (count($out) < $count && array_filter($buckets)) {
            foreach (array_keys($buckets) as $kind) {
                while ($p = array_shift($buckets[$kind])) {
                    if (($taken[$kind] ?? 0) >= ($perKind[$kind] ?? INF)) {
                        $buckets[$kind] = [];   // esse tipo já tem o suficiente
                        break;
                    }
                    if (($groups[$p['group']] ?? 0) >= $capGroup || $spent + $p['cost'] > $budget || ($p['src'] === 'otm' && self::near($p, $spots))) {
                        continue;   // grupo cheio ou estoura o orçamento: tenta o próximo
                    }
                    $groups[$p['group']] = ($groups[$p['group']] ?? 0) + 1;
                    $taken[$kind] = ($taken[$kind] ?? 0) + 1;
                    if ($p['src'] === 'otm') {
                        $spots[] = $p;
                    }
                    $spent += $p['cost'];
                    $out[] = $p;
                    break;
                }
                if (count($out) >= $count) {
                    break;
                }
            }
        }

        // 4) detalhes (descrição, site) só dos escolhidos da OpenTripMap: economiza pedidos
        // 5) dicas em português (Wikipédia em português, sem IA) para as atrações escolhidas
        $this->pt = $this->wiki->portuguese(array_column(array_filter($out, fn ($p) => $p['src'] === 'otm'), 'wikidata'));

        return array_map(function ($p) {
            $c = $this->finish($p);   // limites do "Adicionar ao quadro" (SuggestionController@save)
            $c['name'] = mb_substr($c['name'], 0, 120);
            $c['city'] = mb_substr((string) $c['city'], 0, 60);
            $c['notes'] = mb_substr($c['notes'], 0, 300);

            return $c;
        }, $out);
    }

    private function sights(string $kind, array $c, int $radius, array $wanted, array $in, array $trip): array
    {
        $kinds = $kind === 'place' && $wanted ? array_values(array_unique([...$wanted, ...self::KIND_OTM['place']])) : self::KIND_OTM[$kind];

        // duas buscas: só os de nota máxima no raio todo (pega o Louvre a 1,2 km da Notre-Dame)
        // e os demais apenas perto do centro; a API corta em 500 lugares do centro para fora
        $top = $this->otm->around($c['lat'], $c['lon'], $kinds, $radius, 500, '3');
        $near = $this->otm->around($c['lat'], $c['lon'], $kinds, min($radius, 1500), 300, '2');
        $list = collect([...$top, ...$near])->unique('xid')
            // mesmo item do Wikidata (Catedral e "Tesouro" = Q2981): fica o principal, o prédio (W/R) antes de um ponto (N)
            ->sortBy(fn ($p) => str_starts_with($p['xid'], 'N') ? 1 : 0)
            ->unique(fn ($p) => ($p['wikidata'] ?? null) ?: $p['xid'])
            ->reject(fn ($p) => array_intersect($p['kinds'], self::NOISE))
            ->reject(fn ($p) => preg_match(self::NOT_ATTRACTION, $p['name']) || self::key($p['name']) === self::key($c['name']))   // nem a própria cidade
            ->reject(fn ($p) => $kind === 'tour' && array_intersect($p['kinds'], ['historic', 'archaeology', 'museums', 'historic_architecture', 'religion']))
            ->values();
        // fama pelo Wikidata (em quantas Wikipédias o lugar aparece); sem resposta, fica 0 e vale só a nota
        // fama de TODOS os candidatos (lotes de 50, uma vez por cidade, cache de 30 dias). Sem corte:
        // a OpenTripMap dá nota 3 ao Louvre e à Fontana di Trevi, e a ordem da lista não diz o que é famoso.
        $fame = $this->wiki->fame($list->pluck('wikidata')->filter()->all());

        return $list
            ->map(function ($p) use ($kind, $c, $wanted, $trip, $fame) {
                $free = (bool) array_intersect($p['kinds'], self::FREE) && ! array_intersect($p['kinds'], ['museums', 'amusements', 'zoos', 'aquariums']);
                $pp = $free ? 0 : (array_intersect($p['kinds'], ['amusement_parks', 'water_parks']) ? 300 : (array_intersect($p['kinds'], ['theatres_and_entertainments']) ? 200 : 100));

                return [
                    'src' => 'otm', 'xid' => $p['xid'], 'name' => $p['name'], 'kind' => $kind, 'city' => $c['name'],
                    'lat' => $p['lat'], 'lon' => $p['lon'], 'free' => $free,
                    'cost' => $pp * $trip['people'],   // ponytail: estimativa fixa em R$ por pessoa; a OpenTripMap não tem preço
                    'group' => self::group($p['kinds']),
                    // fama pesa mais: log de "em quantas Wikipédias" (Louvre ~230 => +8; fonte de praça ~3 => +2)
                    // fama manda: Louvre (nota 3, ~200 Wikipédias) passa a frente de fonte de praça (nota 7, ~3)
                    'score' => OpenTripMap::score($p['rate']) / 4 + 1.5 * log(1 + ($fame[$p['wikidata'] ?? ''] ?? 0))
                        + (array_intersect($p['kinds'], $wanted) ? 2 : 0) - min(1, $p['dist'] / max(1, 10000)),
                    'tags' => $p['kinds'],
                    'fame' => $fame[$p['wikidata'] ?? ''] ?? 0,   // em quantas Wikipédias aparece
                    'wikidata' => $p['wikidata'] ?? null,
                ];
            })->all();
    }

    private function food(array $list, array $c, array $in, array $trip): array
    {
        $eco = $in['focus'] === 'economizar';
        $pp = ['economizar' => 60, 'equilibrado' => 120, 'experiências' => 250][$in['focus']] ?? 120;   // R$ por pessoa, estimativa
        $foodie = in_array('Gastronomia', $in['interests'] ?? [], true);

        return collect($list)->map(function ($p) use ($c, $trip, $eco, $pp, $foodie) {
            $chain = (bool) array_filter(self::CHAINS, fn ($n) => str_contains(mb_strtolower($p['name']), $n));
            $local = (bool) array_intersect($p['cuisine'], ['french', 'regional', 'local', strtolower($trip['country'])]);

            return [
                'src' => 'osm', 'name' => $p['name'], 'kind' => 'food', 'city' => $c['name'], 'lat' => $p['lat'], 'lon' => $p['lon'], 'free' => false,
                'cost' => ($p['type'] === 'cafe' || $p['type'] === 'ice_cream' ? (int) ($pp / 3) : $pp) * $trip['people'],
                'group' => 'food-'.($p['cuisine'][0] ?? $p['type']),
                'score' => $p['quality'] + ($chain ? ($eco ? 1 : -4) : 0) + ($foodie && $local ? 2 : 0) + ($p['type'] === 'restaurant' ? 1 : 0),
                'osm' => $p,
            ];
        })->all();
    }

    private function stays(array $list, array $c, array $trip): array
    {
        $nights = max(1, $trip['nights'] ?? 1);
        $rooms = (int) ceil(max(1, $trip['people']) / 2);
        $night = [1 => 250, 2 => 350, 3 => 550, 4 => 900, 5 => 1800];   // R$ por quarto/noite, estimativa

        $like = ['economizar' => [0, 1, 2], 'equilibrado' => [3, 4], 'experiências' => [4, 5]][$this->in['focus'] ?? 'equilibrado'] ?? [3, 4];

        return collect($list)->map(fn ($p) => [
            'src' => 'osm', 'name' => $p['name'], 'kind' => 'hotel', 'city' => $c['name'], 'lat' => $p['lat'], 'lon' => $p['lon'], 'free' => false,
            'cost' => ($p['type'] === 'hostel' ? 150 * max(1, $trip['people']) : ($night[$p['stars'] ?? 3] ?? 550) * $rooms) * $nights,
            'group' => 'stay-'.$p['type'],
            'score' => $p['quality'] + (in_array($p['stars'] ?? ($p['type'] === 'hostel' ? 0 : 3), $like, true) ? 3 : 0),
            'osm' => $p,
        ])->all();
    }

    private function moves(array $cities, array $trip): array
    {
        $out = [];
        for ($i = 1; $i < count($cities); $i++) {
            [$a, $b] = [$cities[$i - 1], $cities[$i]];
            $out[] = ['src' => 'route', 'name' => "Trajeto $a → $b", 'kind' => 'move', 'city' => $a, 'free' => false, 'cost' => 0,
                'group' => 'move', 'score' => 1, 'from' => $a, 'to' => $b];
        }

        return $out;
    }

    /** Completa o card: descrição, links e selos. */
    private function finish(array $p): array
    {
        $base = ['name' => $p['name'], 'kind' => $p['kind'], 'city' => $p['city'], 'cost' => (float) $p['cost'], 'free' => $p['free'],
            'onsite' => false, 'buy_note' => '', 'buy' => '', 'checked' => true, 'source' => 'OpenStreetMap'];
        $maps = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($p['name'].', '.$p['city']);

        if ($p['src'] === 'otm') {
            try {
                $d = $this->otm->details($p['xid']);
            } catch (PlacesException) {
                $d = [];
            }
            $pt = $this->pt[$p['wikidata'] ?? ''] ?? null;   // tem artigo em português? usa a 1ª frase dele
            $text = self::firstSentence($pt['text'] ?? $d['text'] ?? '');

            return array_merge($base, [
                'notes' => $text ?: self::describe($p['tags']),
                'link' => SafeUrl::check($d['url'] ?? '') ?: SafeUrl::check($pt['url'] ?? '') ?: SafeUrl::check($d['wikipedia'] ?? '') ?: $maps,
                'buy' => $p['free'] ? '' : 'https://www.getyourguide.com.br/s/?q='.rawurlencode($p['name'].' '.$p['city']),
                'source' => 'OpenTripMap',
                'fame' => $p['fame'],
                'wikidata' => $p['wikidata'],
            ]);
        }
        if ($p['src'] === 'route') {
            return array_merge($base, ['notes' => 'Compare trem, ônibus, voo e carro para este trecho.', 'link' => 'https://www.rome2rio.com/map/'.rawurlencode($p['from']).'/'.rawurlencode($p['to']), 'checked' => false, 'source' => 'Rome2Rio']);
        }

        $o = $p['osm'];
        if ($p['kind'] === 'hotel') {
            $t = $this->trip;
            $l = Links::stay($o['name'], $p['city'], $t['countryName'] ?? '', (int) ($t['people'] ?? 2), $t['start'] ?? null, $t['end'] ?? null);

            return array_merge($base, [
                'notes' => trim($o['label'].($o['stars'] ? ' '.str_repeat('★', $o['stars']) : '').($o['address'] ? ' · '.$o['address'] : '')),
                'link' => $o['website'] ?: $maps,
                'buy' => $l['booking'][1],
                'buy_note' => 'Preço e disponibilidade no site de reserva.',
            ]);
        }
        $cz = array_map(fn ($c) => self::CUISINE[$c] ?? str_replace('_', ' ', $c), array_slice($o['cuisine'], 0, 2));

        return array_merge($base, [
            'notes' => trim($o['label'].($cz ? ' · cozinha '.implode(', ', $cz) : '').($o['address'] ? ' · '.$o['address'] : '')),
            'link' => $o['website'] ?: $maps,
            'onsite' => true,
            'buy_note' => $o['hours'] ? mb_substr('Horário: '.$o['hours'], 0, 150) : '',   // o "salvar" aceita até 160
        ]);
    }

    /** Mantém a ordem por nota, mas intercalando as cidades. */
    private static function interleave(array $list): array
    {
        $byCity = [];
        foreach ($list as $p) {
            $byCity[$p['city']][] = $p;
        }
        $out = [];
        while ($byCity) {
            foreach ($byCity as $city => &$items) {
                $out[] = array_shift($items);
                if (! $items) {
                    unset($byCity[$city]);
                }
            }
            unset($items);
        }

        return $out;
    }

    /** Já tem uma atração escolhida a menos de 350 m? */
    private static function near(array $p, array $spots): bool
    {
        foreach ($spots as $s) {
            if (111320 * hypot($p['lat'] - $s['lat'], ($p['lon'] - $s['lon']) * cos(deg2rad($p['lat']))) < 350) {
                return true;
            }
        }

        return false;
    }

    /** Grupo para variar: não trazer 5 igrejas ou 5 museus. */
    private static function group(array $kinds): string
    {
        foreach (['museums', 'religion', 'gardens_and_parks', 'natural', 'theatres_and_entertainments', 'amusements', 'fortifications', 'monuments_and_memorials', 'palaces', 'architecture', 'historic', 'urban_environment'] as $g) {
            if (in_array($g, $kinds, true)) {
                return $g;
            }
        }

        return $kinds[0] ?? 'other';
    }

    private static function describe(array $kinds): string
    {
        $pt = ['museums' => 'Museu', 'cathedrals' => 'Catedral', 'churches' => 'Igreja', 'religion' => 'Lugar religioso', 'gardens_and_parks' => 'Parque ou jardim',
            'palaces' => 'Palácio', 'castles' => 'Castelo', 'monuments_and_memorials' => 'Monumento', 'bridges' => 'Ponte', 'towers' => 'Torre',
            'view_points' => 'Mirante', 'theatres_and_entertainments' => 'Teatro ou espetáculo', 'squares' => 'Praça', 'historic_architecture' => 'Arquitetura histórica',
            'zoos' => 'Zoológico', 'aquariums' => 'Aquário', 'amusement_parks' => 'Parque de diversões', 'marketplaces' => 'Mercado', 'malls' => 'Shopping', 'beaches' => 'Praia'];
        foreach ($pt as $k => $label) {
            if (in_array($k, $kinds, true)) {
                return $label.'.';
            }
        }

        return 'Ponto turístico.';
    }

    private static function firstSentence(string $t): string
    {
        $t = preg_replace('/\s*\(\s*listen\s*\)/iu', '', $t);
        // Wikipédia em português: "Vênus de Milo(pt-BR) ou Vénus de Milo(pt-PT?)" => fica a grafia do Brasil
        $t = preg_replace('/\s*\(pt-BR\)\s+ou\s+[^(]*?\(pt-PT\??\)/u', '', $t);
        $t = preg_replace('/\s*\(pt-(?:BR|PT)\??\)/u', '', $t);                                   // primeiro o "(listen)" de dentro
        $t = preg_replace('/\s*\((?:[^()]*\[[^\]]*\][^()]*|[^()]*pronunciation[^()]*)\)/iu', '', $t);   // depois "(French: [nɔtʁə dam]; ...)
        // parênteses de idioma que sobram: "(; Greek: Αφροδίτη…)", "(English: National Stadium)", "(literally ...)"
        $t = preg_replace('/\s*\((?:\s*;|[^()]*\b(?:French|Greek|English|Italian|Latin|Portuguese|Spanish|German|Arabic|literally|francês|inglês|italiano|latim|grego|em português|literalmente)\b)[^()]*\)/u', '', $t);
        $t = preg_replace('/\s*\[[^\]]*\]/u', '', $t);   // notas de rodapé [1] e colchetes que sobrarem
        $t = trim(preg_replace('/\s+/', ' ', $t));
        if ($t === '') {
            return '';
        }
        // 1ª frase; se ficar curta demais (abreviação como "séc." ou "a.C."), junta a seguinte
        $parts = preg_split('/(?<=[.!?])\s/u', $t);
        $s = array_shift($parts);
        while ($parts && mb_strlen($s) < 60) {
            $s .= ' '.array_shift($parts);
        }

        return mb_strlen($s) > 220 ? mb_substr($s, 0, 217).'…' : $s;
    }

    /** Chave para comparar nomes: sem acento, sem palavras genéricas ("cathedral of", "the", "de la"...). */
    public static function key(string $name): string
    {
        $s = mb_strtolower(trim($name));
        $s = class_exists(\Normalizer::class)
            ? preg_replace('/\p{Mn}+/u', '', \Normalizer::normalize($s, \Normalizer::FORM_D))
            : (iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s);
        $s = preg_replace('/[^a-z0-9 ]+/', ' ', $s);
        $stop = ['the', 'of', 'de', 'du', 'des', 'la', 'le', 'les', 'l', 'd', 'a', 'an', 'cathedral', 'cathedrale', 'church', 'eglise', 'basilica', 'basilique',
            'museum', 'musee', 'museo', 'palace', 'palais', 'tower', 'tour', 'treasure', 'tresor', 'saint', 'st', 'sainte',
            // português (nomes que você escreve nos cards): "Museu do Louvre" = "Louvre Museum", "Torre Eiffel" = "Eiffel Tower"
            'museu', 'do', 'da', 'dos', 'das', 'e', 'o', 'os', 'as', 'igreja', 'catedral', 'basilica', 'palacio', 'torre'];

        return implode(' ', array_diff(array_filter(explode(' ', $s)), $stop));
    }

    /** Já está no quadro? Nome-chave igual ou um contido no outro ("Catedral de Notre-Dame e Île de la Cité" ⊃ "Notre Dame"). */
    public static function onBoard(string $name, array $skipKeys): bool
    {
        $k = self::key($name);
        foreach ($skipKeys as $s) {
            if ($k !== '' && $s !== '' && ($k === $s || (mb_strlen($k) >= 5 && mb_strlen($s) >= 5 && (str_contains($s, $k) || str_contains($k, $s))))) {
                return true;
            }
        }

        return false;
    }

    /** Mesmo lugar? Nome-chave igual ou contido um no outro, e perto (menos de 600 m). */
    public static function same(array $a, array $b): bool
    {
        if ($a['kind'] !== $b['kind'] && ! ($a['src'] === 'otm' && $b['src'] === 'otm')) {
            return false;
        }
        [$ka, $kb] = [self::key($a['name']), self::key($b['name'])];
        if ($ka === '' || $kb === '') {
            return false;
        }
        $similar = $ka === $kb || (mb_strlen($ka) >= 5 && mb_strlen($kb) >= 5 && (str_contains($ka, $kb) || str_contains($kb, $ka)));
        if (! $similar || ! isset($a['lat'], $b['lat'])) {
            return $similar;
        }
        $m = 111320 * hypot($a['lat'] - $b['lat'], ($a['lon'] - $b['lon']) * cos(deg2rad($a['lat'])));

        return $m < 600;
    }
}
