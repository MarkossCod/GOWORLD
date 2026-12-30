<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // IA do chat do World. As chaves ficam só no .env; o navegador nunca as recebe.
    'ai' => [
        'web_search' => (bool) env('AI_WEB_SEARCH', true),
        'timeout' => (int) env('AI_TIMEOUT', 60),
    ],
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],
    // Lugares reais (plano grátis: uso não comercial, 5.000 pedidos/dia)
    'opentripmap' => [
        'key' => env('OPENTRIPMAP_KEY'),
    ],
    // Comida e hospedagem reais (OpenStreetMap / Overpass, sem chave; servidor público, uso moderado)
    'osm' => [
        'overpass' => env('OSM_OVERPASS_URL', 'https://overpass-api.de/api/interpreter'),
    ],
    // Fama dos lugares (Wikidata). A Wikimedia pede um contato no cabeçalho de quem consulta.
    'wikidata' => [
        'contact' => env('WIKIMEDIA_CONTACT'),
    ],
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-5-mini'),
    ],

];
