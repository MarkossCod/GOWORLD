<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripInvite extends Model
{
    // sem I, L, O, 0 e 1 para não confundir ao digitar
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** 14 caracteres com random_int (gerador criptográfico): ~69 bits. */
    public static function newToken(): string
    {
        do {
            $t = '';
            for ($i = 0; $i < 14; $i++) {
                $t .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (self::where('token', $t)->exists());

        return $t;
    }

    /** Aceita o código sozinho ou o link inteiro colado, com ou sem traços/espaços. */
    public static function parse(?string $input): ?string
    {
        $s = strtoupper((string) $input);
        $s = preg_replace('~^.*/CONVITE/~', '', $s);
        $s = preg_replace('/[^A-Z0-9]/', '', $s);

        return preg_match('/^['.self::ALPHABET.']{14}$/', $s) ? $s : null;
    }

    public function expired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
