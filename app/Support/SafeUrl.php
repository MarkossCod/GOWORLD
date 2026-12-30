<?php

namespace App\Support;

/**
 * Validação de links (item 11): só https, sem usuário/senha na URL,
 * host com ponto, sem IP (v4/v6) e até 2000 caracteres. Link recusado vira "".
 */
final class SafeUrl
{
    public static function check(?string $url): string
    {
        $u = trim((string) $url);
        if ($u === '' || strlen($u) > 2000 || ! filter_var($u, FILTER_VALIDATE_URL)) {
            return '';
        }
        $p = parse_url($u);
        $host = $p['host'] ?? '';
        if (strtolower($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['pass'])
            || ! str_contains($host, '.') || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
            return '';
        }

        return $u;
    }
}
