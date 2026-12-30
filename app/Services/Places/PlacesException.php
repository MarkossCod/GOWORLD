<?php

namespace App\Services\Places;

use RuntimeException;

class PlacesException extends RuntimeException
{
    /** reason: no_key | not_found | rate_limited | unavailable */
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
