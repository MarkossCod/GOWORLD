<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** OpenAI / ChatGPT (API paga por uso). A chave fica só no .env. */
class OpenAiProvider implements AiProvider
{
    public function ask(string $prompt, bool $webSearch): AiResult
    {
        $key = config('services.openai.key');
        if (! $key) {
            throw new AiException('no_key');
        }
        $body = ['model' => config('services.openai.model'), 'input' => $prompt];
        if ($webSearch) {
            $body['tools'] = [['type' => 'web_search']];
        }

        try {
            $res = Http::timeout(config('services.ai.timeout'))
                ->withToken($key)
                ->post('https://api.openai.com/v1/responses', $body);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            throw new AiException('unavailable');
        }

        if ($res->status() === 429) {
            throw new AiException('rate_limited');
        }
        if ($res->failed()) {
            Log::warning('OpenAI falhou', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500)]);
            throw new AiException('unavailable');
        }

        $text = '';
        $sources = [];
        foreach ($res->json('output') ?? [] as $out) {
            if (($out['type'] ?? '') !== 'message') {
                continue;
            }
            foreach ($out['content'] ?? [] as $c) {
                $text .= $c['text'] ?? '';
                foreach ($c['annotations'] ?? [] as $a) {
                    if (($a['type'] ?? '') === 'url_citation' && ! empty($a['url'])) {
                        $sources[] = ['url' => $a['url'], 'title' => $a['title'] ?? ''];
                    }
                }
            }
        }

        if ($text === '') {
            throw new AiException('bad_response');
        }

        return new AiResult($text, $sources);
    }
}
