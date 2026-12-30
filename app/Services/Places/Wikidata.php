<?php

namespace App\Services\Places;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fama de um lugar = em quantas Wikipédias (idiomas) ele tem artigo. Louvre ~200, fonte de praça ~3.
 * Wikidata é aberto (CC0) e sem chave; pede um User-Agent que identifique o app. Cache de 30 dias.
 * Conta só Wikipédias (enwiki, frwiki...), não Wikivoyage/Commons.
 */
class Wikidata
{
    /** ['Q19675' => 230, ...]. Se a consulta falhar, devolve vazio e o World segue sem esse critério. */
    public function fame(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, fn ($q) => preg_match('/^Q\d+$/', (string) $q))));
        $out = [];
        $missing = [];
        foreach ($ids as $q) {
            $v = Cache::get("wd:fame:$q");
            $v === null ? $missing[] = $q : $out[$q] = $v;
        }

        // Bloqueado há pouco (429)? Não insiste: espera 10 min e segue sem a fama por enquanto.
        if (! $missing || Cache::has('wd:cooldown')) {
            return $out;
        }

        // API principal do Wikidata (wbgetentities): até 50 itens por pedido; conta os artigos em cada idioma
        foreach (array_chunk($missing, 50) as $i => $chunk) {
            if ($i > 0) {
                usleep(500_000);   // um lote a cada meio segundo: o Wikidata bloqueia (429) quem pede rápido demais
            }
            try {
                $res = Http::timeout(25)->withHeaders(['User-Agent' => self::agent(), 'Api-User-Agent' => self::agent()])
                    ->get('https://www.wikidata.org/w/api.php', [
                        'action' => 'wbgetentities', 'ids' => implode('|', $chunk), 'props' => 'sitelinks', 'format' => 'json', 'maxlag' => 5,
                    ]);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::warning('Wikidata sem conexão', ['erro' => mb_substr($e->getMessage(), 0, 300)]);
                break;   // sem conexão: não adianta tentar os outros lotes agora
            }
            if ($res->status() === 429) {
                Cache::put('wd:cooldown', true, now()->addMinutes(10));
                Log::warning('Wikidata pediu para esperar (429); 10 minutos sem consultar a fama.');
                break;
            }
            if ($res->failed()) {
                Log::warning('Wikidata falhou', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
                continue;
            }
            foreach ($res->json('entities') ?? [] as $q => $e) {
                $n = count(array_filter(array_keys($e['sitelinks'] ?? []), fn ($k) => str_ends_with($k, 'wiki') && $k !== 'commonswiki'));
                $out[$q] = $n;
                Cache::put("wd:fame:$q", $n, now()->addDays(30));
            }
        }

        return $out;
    }

    /**
     * "O que é" cada item (propriedade P31 do Wikidata): ['Q12418' => ['Q3305213'], ...].
     * Serve para tirar o que não é passeio (pessoa, estátua, quadro). Cache de 30 dias.
     */
    public function types(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, fn ($q) => preg_match('/^Q\d+$/', (string) $q))));
        $out = [];
        $missing = [];
        foreach ($ids as $q) {
            $v = Cache::get("wd:p31:$q");
            $v === null ? $missing[] = $q : $out[$q] = $v;
        }
        if (! $missing || Cache::has('wd:cooldown')) {
            return $out;
        }
        foreach (array_chunk($missing, 50) as $i => $chunk) {
            if ($i > 0) {
                usleep(500_000);
            }
            try {
                $res = Http::timeout(20)->withHeaders(['User-Agent' => self::agent(), 'Api-User-Agent' => self::agent()])
                    ->get('https://www.wikidata.org/w/api.php', ['action' => 'wbgetentities', 'ids' => implode('|', $chunk), 'props' => 'claims', 'format' => 'json']);
            } catch (\Illuminate\Http\Client\ConnectionException) {
                break;
            }
            if ($res->status() === 429) {
                Cache::put('wd:cooldown', true, now()->addMinutes(10));
                break;
            }
            foreach ($res->json('entities') ?? [] as $q => $e) {
                $types = array_values(array_filter(array_map(fn ($c) => $c['mainsnak']['datavalue']['value']['id'] ?? null, $e['claims']['P31'] ?? [])));
                $out[$q] = $types;
                Cache::put("wd:p31:$q", $types, now()->addDays(30));
            }
        }

        return $out;
    }

    /**
     * Resumo em português, sem IA: o Wikidata diz qual é o artigo na Wikipédia em português (ptwiki)
     * e a própria Wikipédia devolve o resumo. Só para os lugares escolhidos (até 12). Cache de 30 dias.
     * Devolve ['Q19675' => ['text' => 'O Museu do Louvre é...', 'url' => 'https://pt.wikipedia.org/wiki/...'], ...].
     * Sem artigo em português (ou se algo falhar), o lugar fica de fora e o World usa o texto que já tinha.
     */
    public function portuguese(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, fn ($q) => preg_match('/^Q\d+$/', (string) $q))));
        $out = [];
        $missing = [];
        foreach ($ids as $q) {
            $v = Cache::get("wd:pt:$q");
            $v === null ? $missing[] = $q : ($v ? $out[$q] = $v : null);
        }
        if (! $missing || Cache::has('wd:cooldown')) {
            return $out;
        }

        // 1) título do artigo em português de cada lugar (um pedido só, até 50)
        try {
            $res = Http::timeout(15)->withHeaders(['User-Agent' => self::agent(), 'Api-User-Agent' => self::agent()])
                ->get('https://www.wikidata.org/w/api.php', [
                    'action' => 'wbgetentities', 'ids' => implode('|', array_slice($missing, 0, 50)), 'props' => 'sitelinks', 'sitefilter' => 'ptwiki', 'format' => 'json',
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return $out;
        }
        if ($res->failed()) {
            return $out;
        }

        // 2) resumo de cada artigo na Wikipédia em português
        foreach ($res->json('entities') ?? [] as $q => $e) {
            $title = $e['sitelinks']['ptwiki']['title'] ?? null;
            $item = null;
            if ($title) {
                try {
                    $r = Http::timeout(10)->withHeaders(['User-Agent' => self::agent(), 'Api-User-Agent' => self::agent()])
                        ->get('https://pt.wikipedia.org/api/rest_v1/page/summary/'.rawurlencode(str_replace(' ', '_', $title)));
                    $text = $r->ok() ? trim((string) $r->json('extract')) : '';
                    if ($text !== '') {
                        $item = ['text' => $text, 'url' => 'https://pt.wikipedia.org/wiki/'.rawurlencode(str_replace(' ', '_', $title))];
                    }
                } catch (\Illuminate\Http\Client\ConnectionException) {
                    continue;   // não guarda no cache: tenta de novo na próxima vez
                }
            }
            Cache::put("wd:pt:$q", $item ?: false, now()->addDays(30));   // false = não tem artigo em português
            if ($item) {
                $out[$q] = $item;
            }
        }

        return $out;
    }

    /**
     * A Wikimedia pede que cada app se identifique com um contato; sem isso o limite de pedidos é bem menor.
     * WIKIMEDIA_CONTACT no .env: um e-mail ou site de contato.
     */
    private static function agent(): string
    {
        $contact = config('services.wikidata.contact') ?: config('app.url');

        return "GoWorld/1.0 ($contact) Laravel";
    }
}
