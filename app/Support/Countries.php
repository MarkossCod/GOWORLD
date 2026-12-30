<?php

namespace App\Support;

/** Os 48 países do planejador, com a moeda de cada um. */
final class Countries
{
    public const ALL = [
        'FR' => ['França', 'EUR'], 'IT' => ['Itália', 'EUR'], 'PT' => ['Portugal', 'EUR'],
        'ES' => ['Espanha', 'EUR'], 'DE' => ['Alemanha', 'EUR'], 'NL' => ['Países Baixos', 'EUR'],
        'BE' => ['Bélgica', 'EUR'], 'AT' => ['Áustria', 'EUR'], 'GR' => ['Grécia', 'EUR'],
        'IE' => ['Irlanda', 'EUR'], 'FI' => ['Finlândia', 'EUR'], 'HR' => ['Croácia', 'EUR'],
        'GB' => ['Reino Unido', 'GBP'], 'CH' => ['Suíça', 'CHF'], 'US' => ['Estados Unidos', 'USD'],
        'CA' => ['Canadá', 'CAD'], 'MX' => ['México', 'MXN'], 'AR' => ['Argentina', 'ARS'],
        'CL' => ['Chile', 'CLP'], 'UY' => ['Uruguai', 'UYU'], 'PE' => ['Peru', 'PEN'],
        'CO' => ['Colômbia', 'COP'], 'BO' => ['Bolívia', 'BOB'], 'PY' => ['Paraguai', 'PYG'],
        'CU' => ['Cuba', 'CUP'], 'JP' => ['Japão', 'JPY'], 'KR' => ['Coreia do Sul', 'KRW'],
        'CN' => ['China', 'CNY'], 'TH' => ['Tailândia', 'THB'], 'VN' => ['Vietnã', 'VND'],
        'ID' => ['Indonésia', 'IDR'], 'SG' => ['Singapura', 'SGD'], 'IN' => ['Índia', 'INR'],
        'AU' => ['Austrália', 'AUD'], 'NZ' => ['Nova Zelândia', 'NZD'], 'ZA' => ['África do Sul', 'ZAR'],
        'EG' => ['Egito', 'EGP'], 'MA' => ['Marrocos', 'MAD'], 'TR' => ['Turquia', 'TRY'],
        'AE' => ['Emirados Árabes Unidos', 'AED'], 'IS' => ['Islândia', 'ISK'], 'NO' => ['Noruega', 'NOK'],
        'SE' => ['Suécia', 'SEK'], 'DK' => ['Dinamarca', 'DKK'], 'CZ' => ['Tchéquia', 'CZK'],
        'HU' => ['Hungria', 'HUF'], 'PL' => ['Polônia', 'PLN'], 'BR' => ['Brasil', 'BRL'],
    ];

    public static function name(string $code): string
    {
        return self::ALL[$code][0] ?? $code;
    }

    public static function currency(string $code): string
    {
        return self::ALL[$code][1] ?? 'BRL';
    }

    /** [código => nome] em ordem alfabética. */
    public static function sorted(): array
    {
        $list = array_map(fn ($c) => $c[0], self::ALL);
        uasort($list, fn ($a, $b) => strcoll(self::plain($a), self::plain($b)));

        return $list;
    }

    private static function plain(string $s): string
    {
        return strtr($s, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'â' => 'a', 'ê' => 'e', 'ô' => 'o', 'ã' => 'a', 'õ' => 'o', 'ç' => 'c']);
    }
}
