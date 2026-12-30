<?php

namespace App\Services\Ai;

use RuntimeException;

class AiException extends RuntimeException
{
    /** reason: rate_limited | unavailable | bad_response | no_key */
    public function __construct(public readonly string $reason, string $message = '')
    {
        parent::__construct($message ?: $reason);
    }
}
