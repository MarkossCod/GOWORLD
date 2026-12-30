<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

// Marca (ou desmarca) um usuário como admin do GoWorld:
//   php artisan goworld:admin admin
//   php artisan goworld:admin admin --remover
Artisan::command('goworld:admin {username} {--remover}', function (string $username) {
    $user = User::where('username', mb_strtolower($username))->first();
    if (! $user) {
        $this->error("Usuário \"$username\" não existe. Crie a conta em /cadastro primeiro.");

        return 1;
    }
    $user->forceFill(['is_admin' => ! $this->option('remover')])->save();
    $this->info($user->is_admin ? "\"$user->username\" agora é admin." : "\"$user->username\" não é mais admin.");
})->purpose('Define quem é admin do GoWorld');

// Testa a OpenTripMap pelo terminal (gasta poucos pedidos; o resultado fica em cache):
//   php artisan goworld:lugares Paris FR
//   php artisan goworld:lugares Roma IT --tipos=museums
Artisan::command('goworld:lugares {cidade} {pais=FR} {--tipos=interesting_places}', function (string $cidade, string $pais) {
    $otm = app(\App\Services\Places\OpenTripMap::class);
    try {
        $c = $otm->city($cidade, $pais);
        $this->info("{$c['name']} ({$c['country']}): {$c['lat']}, {$c['lon']}");
        $list = $otm->around($c['lat'], $c['lon'], explode(',', $this->option('tipos')));
        $this->line(count($list).' lugares encontrados. Os 10 mais bem avaliados:');
        $this->table(['Nota', 'Lugar', 'Categorias'], collect($list)->take(10)->map(fn ($p) => [$p['rate'], $p['name'], implode(', ', array_slice($p['kinds'], 0, 3))])->all());
        $d = $otm->details($list[0]['xid'] ?? '');
        $this->line("Detalhe de \"{$d['name']}\": ".mb_substr($d['text'] ?: '(sem descrição)', 0, 200));
    } catch (\App\Services\Places\PlacesException $e) {
        $this->error([
            'no_key' => 'Falta OPENTRIPMAP_KEY no .env.',
            'not_found' => 'Cidade não encontrada (confira o nome e o código do país).',
            'rate_limited' => 'Limite de pedidos da OpenTripMap atingido. Tente mais tarde.',
            'unavailable' => 'A OpenTripMap não respondeu. Veja storage/logs/laravel.log.',
        ][$e->reason]);

        return 1;
    }
})->purpose('Testa a busca de lugares reais na OpenTripMap');

// Testa o OpenStreetMap pelo terminal (comida ou hospedagem perto do centro da cidade):
//   php artisan goworld:osm Paris FR
//   php artisan goworld:osm Paris FR --tipo=hospedagem
Artisan::command('goworld:osm {cidade} {pais=FR} {--tipo=comida}', function (string $cidade, string $pais) {
    try {
        $c = app(\App\Services\Places\OpenTripMap::class)->city($cidade, $pais);   // centro da cidade
        $osm = app(\App\Services\Places\OpenStreetMap::class);
        $stay = $this->option('tipo') === 'hospedagem';
        $list = $stay ? $osm->stays($c['lat'], $c['lon']) : $osm->food($c['lat'], $c['lon']);
        $this->info(count($list).' '.($stay ? 'hospedagens' : 'lugares para comer')." perto do centro de {$c['name']}. Os 10 com cadastro mais completo:");
        $this->table(['Tipo', 'Nome', $stay ? 'Estrelas' : 'Cozinha', 'Site'], collect($list)->take(10)->map(fn ($p) => [
            $p['label'], $p['name'], $stay ? ($p['stars'] ? str_repeat('★', $p['stars']) : '-') : (implode(', ', array_slice($p['cuisine'], 0, 2)) ?: '-'), $p['website'] ? 'sim' : '-',
        ])->all());
        if ($stay && $list) {
            $l = \App\Support\Links::stay($list[0]['name'], $c['name'], $pais, 2, null, null);
            $this->line("Ver preços de \"{$list[0]['name']}\": {$l['booking'][1]}");
        }
        $this->line('Dados © colaboradores do OpenStreetMap (ODbL).');
    } catch (\App\Services\Places\PlacesException $e) {
        $this->error([
            'no_key' => 'Falta OPENTRIPMAP_KEY no .env (ela acha o centro da cidade).',
            'not_found' => 'Cidade não encontrada (confira o nome e o código do país).',
            'rate_limited' => 'O servidor do OpenStreetMap está ocupado. Tente daqui a pouco.',
            'unavailable' => 'O OpenStreetMap não respondeu. Veja storage/logs/laravel.log.',
        ][$e->reason]);

        return 1;
    }
})->purpose('Testa a busca de comida e hospedagem no OpenStreetMap');

// Testa o "cérebro" do World com dados reais (o mesmo que o chat vai usar):
//   php artisan goworld:world Paris FR --interesses="Arte e museus,História"
//   php artisan goworld:world "Paris,Lyon" FR --tipos=place,food,hotel,move --qtd=12 --orcamento=3000
Artisan::command('goworld:world {cidades} {pais=FR} {--tipos=place,tour,food,hotel} {--interesses=} {--ritmo=moderado} {--foco=equilibrado} {--qtd=8} {--orcamento=0} {--pessoas=2}', function (string $cidades, string $pais) {
    $in = [
        'kinds' => explode(',', $this->option('tipos')), 'cities' => $cidades,
        'interests' => array_filter(array_map('trim', explode(',', $this->option('interesses')))),
        'budget' => (float) $this->option('orcamento'), 'per' => 'total', 'pace' => $this->option('ritmo'),
        'focus' => $this->option('foco'), 'count' => (int) $this->option('qtd'),
    ];
    $trip = ['country' => $pais, 'countryName' => \App\Support\Countries::name($pais), 'people' => (int) $this->option('pessoas'), 'nights' => 5, 'start' => null, 'end' => null];
    try {
        $list = app(\App\Services\Places\WorldPlanner::class)->suggest($in, $trip);
    } catch (\App\Services\Places\PlacesException $e) {
        $this->error(['no_key' => 'Falta OPENTRIPMAP_KEY no .env.', 'not_found' => 'Cidade não encontrada.', 'rate_limited' => 'Limite atingido; tente mais tarde.', 'unavailable' => 'Fonte fora do ar; veja storage/logs/laravel.log.'][$e->reason]);

        return 1;
    }
    $kinds = \App\Models\Item::KINDS;
    $this->table(['Tipo', 'Sugestão', 'Cidade', 'Custo (R$)', 'Fonte', 'Dica'], array_map(fn ($s) => [
        $kinds[$s['kind']][0] ?? $s['kind'], $s['name'], $s['city'], $s['free'] ? 'grátis' : number_format($s['cost'], 0, ',', '.'), $s['source'], mb_substr($s['notes'], 0, 60),
    ], $list));
    $this->line('Total estimado: R$ '.number_format(array_sum(array_column($list, 'cost')), 0, ',', '.').' · Dados © OpenStreetMap / OpenTripMap / Wikipédia.');
})->purpose('Testa as sugestões do World com lugares reais');

// Valida o "cérebro" do World em vários cenários reais e confere as regras automaticamente:
//   php artisan goworld:validar
Artisan::command('goworld:validar', function () {
    $planner = app(\App\Services\Places\WorldPlanner::class);
    $kinds = \App\Models\Item::KINDS;
    $base = ['interests' => [], 'budget' => 0, 'per' => 'total', 'pace' => 'moderado', 'focus' => 'equilibrado'];
    $scenarios = [
        ['Paris: arte e história, só lugares, 12 ideias', 'FR', ['cities' => 'Paris', 'kinds' => ['place'], 'interests' => ['Arte e museus', 'História'], 'count' => 12], ['famosos' => ['Louvre', 'Orsay', 'Notre', 'Eiffel', 'Sainte-Chapelle', 'Pompidou', 'Panthéon', 'Arc de Triomphe', 'Sacré']]],
        ['Roma: tudo padrão, 8 ideias', 'IT', ['cities' => 'Roma', 'kinds' => ['place', 'tour', 'food', 'hotel'], 'count' => 8], ['famosos' => ['Colosse', 'Pantheon', 'Trevi', 'Vatican', 'Forum', 'Fórum', 'Navona', 'Spanish Steps', 'Castel']]],
        ['Lisboa + Porto: orçamento R$ 4.000 total', 'PT', ['cities' => 'Lisboa,Porto', 'kinds' => ['place', 'food', 'hotel', 'move'], 'count' => 12, 'budget' => 4000], ['cidades' => 2, 'trajeto' => true]],
        ['Rio: praia e natureza, economizar', 'BR', ['cities' => 'Rio de Janeiro', 'kinds' => ['place', 'food', 'hotel'], 'interests' => ['Praia', 'Natureza'], 'focus' => 'economizar', 'count' => 8], ['hotel_max' => 3]],
        ['Paris: só comida, experiências', 'FR', ['cities' => 'Paris', 'kinds' => ['food'], 'focus' => 'experiências', 'count' => 6], ['sem_rede' => true]],
        ['Cidade que não existe', 'FR', ['cities' => 'Xyzqwerty', 'kinds' => ['place'], 'count' => 4], ['erro' => 'not_found']],
    ];
    $chains = ["mcdonald", 'burger king', 'kfc', 'subway', 'starbucks', "o'tacos", 'domino', 'pizza hut', 'five guys'];
    $ok = 0;
    $total = 0;

    foreach ($scenarios as [$title, $country, $in, $expect]) {
        $in += $base;
        $trip = ['country' => $country, 'countryName' => \App\Support\Countries::name($country), 'people' => 2, 'nights' => 4, 'start' => '2027-06-01', 'end' => '2027-06-05'];
        $this->newLine();
        $this->line("<options=bold>▶ $title</>");
        $checks = [];
        try {
            $t0 = microtime(true);
            $list = $planner->suggest($in, $trip);
            $secs = round(microtime(true) - $t0, 1);
        } catch (\App\Services\Places\PlacesException $e) {
            $checks['Avisa o erro certo ('.($expect['erro'] ?? 'nenhum').')'] = ($expect['erro'] ?? null) === $e->reason;
            $list = null;
        }

        if ($list !== null) {
            $this->table(['Tipo', 'Sugestão', 'Cidade', 'R$', 'Dica'], array_map(fn ($s) => [$kinds[$s['kind']][0] ?? $s['kind'], $s['name'], $s['city'], $s['free'] ? 'grátis' : number_format($s['cost'], 0, ',', '.'), mb_substr($s['notes'], 0, 45)], $list));
            $names = array_column($list, 'name');
            $keys = array_filter(array_map([\App\Services\Places\WorldPlanner::class, 'key'], $names));
            $checks['Trouxe sugestões ('.count($list).' de '.$in['count'].", em {$secs}s)"] = count($list) > 0 && count($list) <= $in['count'];
            $checks['Nenhum lugar repetido'] = count($keys) === count(array_unique($keys));
            $checks['Todos os links são https'] = collect($list)->every(fn ($s) => str_starts_with($s['link'], 'https://') && ($s['buy'] === '' || str_starts_with($s['buy'], 'https://')));
            $checks['Dicas sem pronúncia/lixo'] = collect($list)->every(fn ($s) => ! preg_match('/\[[^\]]*\]|\(listen\)/i', $s['notes']));
            $checks['No máximo 2 hotéis por cidade'] = collect($list)->where('kind', 'hotel')->countBy('city')->every(fn ($n) => $n <= 2);
            $checks['Só os tipos pedidos'] = collect($list)->every(fn ($s) => in_array($s['kind'], $in['kinds'], true));
            $ids = array_filter(array_column($list, 'wikidata'));
            $types = app(\App\Services\Places\Wikidata::class)->types($ids);
            $notPlace = collect($list)->filter(fn ($s) => array_intersect($types[$s['wikidata'] ?? ''] ?? [], \App\Services\Places\WorldPlanner::NOT_PLACE_TYPES))->pluck('name');
            $checks['Sem pessoas nem obras de arte'.($notPlace->isEmpty() ? '' : ' ('.$notPlace->implode(', ').')')] = $notPlace->isEmpty();
            if ($in['budget'] > 0) {
                $sum = array_sum(array_column($list, 'cost'));
                $checks['Cabe no orçamento (R$ '.number_format($sum, 0, ',', '.').' de '.number_format($in['budget'], 0, ',', '.').')'] = $sum <= $in['budget'];
            }
            if (isset($expect['famosos'])) {
                // medida objetiva (não uma lista de nomes): atração que aparece em 30+ Wikipédias
                $sights = collect($list)->where('source', 'OpenTripMap');
                $famous = $sights->filter(fn ($s) => ($s['fame'] ?? 0) >= 30);
                $checks["Lugares famosos ({$famous->count()} de {$sights->count()} atrações em 30+ Wikipédias: ".$famous->pluck('name')->take(4)->implode(', ').')'] = $famous->count() >= min(2, $sights->count());
            }
            if (isset($expect['cidades'])) {
                $checks['Sugere nas '.$expect['cidades'].' cidades'] = count(array_unique(array_column($list, 'city'))) >= $expect['cidades'];
            }
            if (isset($expect['trajeto'])) {
                $checks['Inclui o trajeto entre as cidades'] = collect($list)->contains('kind', 'move');
            }
            if (isset($expect['hotel_max'])) {
                $checks['Hotéis baratos (até '.$expect['hotel_max'].'★ ou albergue)'] = collect($list)->where('kind', 'hotel')->every(fn ($s) => mb_substr_count($s['notes'], '★') <= $expect['hotel_max']);
            }
            if (isset($expect['sem_rede'])) {
                $checks['Sem redes de fast food'] = collect($names)->every(fn ($n) => ! collect($chains)->contains(fn ($c) => str_contains(mb_strtolower($n), $c)));
            }
            if (isset($expect['erro'])) {
                $checks['Deveria ter avisado "'.$expect['erro'].'"'] = false;
            }
        }

        foreach ($checks as $label => $pass) {
            $total++;
            $ok += $pass ? 1 : 0;
            $this->line(($pass ? '  <fg=green>✔</>' : '  <fg=red>✘</>').' '.$label);
        }
    }

    $this->newLine();
    $ok === $total ? $this->info("Validação: $ok de $total conferências passaram.") : $this->error("Validação: $ok de $total conferências passaram.");

    return $ok === $total ? 0 : 1;
})->purpose('Valida as sugestões do World em vários cenários reais');
