<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Google Gemini (tem plano gratuito com limite diário). A chave fica só no .env. */
class GeminiProvider implements AiProvider
{
    public function ask(string $prompt, bool $webSearch): AiResult
    {
        $key = config('services.gemini.key');
        if (! $key) {
            throw new AiException('no_key');
        }
        $model = config('services.gemini.model');
        $body = [
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => 0.7],
        ];
        if ($webSearch) {
            $body['tools'] = [['google_search' => new \stdClass]];
        }

        try {
            $res = Http::timeout(config('services.ai.timeout'))
                ->withHeaders(['x-goog-api-key' => $key])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $body);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            throw new AiException('unavailable');
        }

        if ($res->status() === 429) {
            Log::warning('Gemini limite', ['web' => $webSearch, 'body' => mb_substr($res->body(), 0, 1500)]);
            // A pesquisa na web pode não ter cota no plano grátis: tenta de novo sem ela
            // (as sugestões vêm sem o selo "link conferido").
            if ($webSearch) {
                return $this->ask($prompt, false);
            }
            throw new AiException('rate_limited');
        }
        if ($res->failed()) {
            Log::warning('Gemini falhou', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500)]);
            throw new AiException('unavailable');
        }

        $cand = $res->json('candidates.0') ?? [];
        $text = collect($cand['content']['parts'] ?? [])->pluck('text')->filter()->implode("\n");

        // title = domínio do site; uri = redirecionamento do Google.
        $sources = collect($cand['groundingMetadata']['groundingChunks'] ?? [])
            ->map(fn ($c) => ['url' => $c['web']['uri'] ?? '', 'title' => $c['web']['title'] ?? ''])
            ->filter(fn ($s) => $s['title'] !== '')
            ->values()->all();

        if ($text === '') {
            throw new AiException('bad_response');
        }

        return new AiResult($text, $sources);
    }
}
