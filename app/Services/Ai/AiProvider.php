<?php

namespace App\Services\Ai;

interface AiProvider
{
    /** Envia o prompt e devolve texto + fontes. */
    public function ask(string $prompt, bool $webSearch): AiResult;
}
