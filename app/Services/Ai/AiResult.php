<?php

namespace App\Services\Ai;

final class AiResult
{
    /** @param array $sources lista de ['url' => ..., 'title' => ...] */
    public function __construct(
        public readonly string $text,
        public readonly array $sources = [],
    ) {}
}
