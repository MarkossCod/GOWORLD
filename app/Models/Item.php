<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Item extends Model
{
    public const KINDS = [
        'place' => ['Lugar', '#1644b0'],
        'tour' => ['Passeio', '#0fb5a2'],
        'hotel' => ['Hospedagem', '#7c5cff'],
        'food' => ['Comida', '#ff6b4a'],
        'move' => ['Transporte', '#f5a524'],
        'shop' => ['Compras', '#ec4899'],
        'other' => ['Outro', '#8a93a8'],
    ];

    public const TIERS = [
        '' => ['Ideias', '#8a93a8', 'Ainda sem prioridade'],
        'S' => ['Imperdível', '#ec4899', 'Não voltamos sem isso'],
        'A' => ['Muito bom', '#ff6b4a', 'Prioridade alta'],
        'B' => ['Legal', '#f5a524', 'Se encaixar bem'],
        'C' => ['Se der tempo', '#0fb5a2', 'Plano B'],
        'D' => ['Talvez', '#7c5cff', 'Deixa anotado'],
    ];

    protected $guarded = ['id', 'trip_id'];

    protected function casts(): array
    {
        return ['cost' => 'float', 'ok' => 'boolean', 'onsite' => 'boolean', 'day' => 'integer'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** Custo em R$ (moeda local x câmbio; sem câmbio conta 0). */
    public function costBrl(?float $rate): float
    {
        return $this->cur === 'LOCAL' ? (float) $this->cost * (float) $rate : (float) $this->cost;
    }
}
