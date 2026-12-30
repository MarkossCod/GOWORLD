<?php

namespace App\Models;

use App\Support\Countries;
use App\Support\Phases;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    protected $fillable = ['owner_id', 'country', 'name', 'start_date', 'end_date', 'people', 'reserve', 'cur_code', 'rate', 'goal'];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'people' => 'integer',
            'reserve' => 'float',
            'rate' => 'float',
            'goal' => 'float',
            'done' => 'array',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class)->orderBy('position');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class)->orderByDesc('date');
    }

    public function countryName(): string
    {
        return Countries::name($this->country);
    }

    public function title(): string
    {
        return $this->name ?: $this->countryName();
    }

    public function nights(): ?int
    {
        return $this->start_date && $this->end_date ? (int) $this->start_date->diffInDays($this->end_date) : null;
    }

    public function daysLeft(): ?int
    {
        return $this->start_date ? (int) CarbonImmutable::today()->diffInDays($this->start_date, false) : null;
    }

    /** Estimado, meta, guardado e % (regras do item 7.1). */
    public function money(): array
    {
        $est = $this->items->sum(fn (Item $i) => $i->costBrl($this->rate));
        $goal = $this->goal ?: $est * (1 + $this->reserve / 100);
        $saved = (float) $this->deposits->sum('amount');

        return [
            'est' => $est,
            'goal' => $goal,
            'saved' => $saved,
            'pct' => $goal > 0 ? (int) min(100, round($saved / $goal * 100)) : 0,
            'rest' => max(0, $goal - $saved),
        ];
    }

    /** Cidades na ordem dos dias, sem repetir a mesma cidade seguida. */
    public function route(): array
    {
        $cities = $this->items
            ->filter(fn (Item $i) => $i->day && $i->city)
            ->sortBy(fn (Item $i) => sprintf('%05d %s', $i->day, $i->time ?? '99'))
            ->pluck('city');

        $route = [];
        foreach ($cities as $c) {
            if (end($route) !== $c) {
                $route[] = $c;
            }
        }

        return $route;
    }

    /**
     * Dias da viagem: [número => data]. Vai da ida até a volta (no máximo 60);
     * sem volta considera 7 dias; sem ida, os dias ficam sem data.
     */
    public function days(): array
    {
        $count = $this->start_date && $this->end_date
            ? min(60, (int) $this->start_date->diffInDays($this->end_date) + 1)
            : 7;
        $out = [];
        for ($n = 1; $n <= $count; $n++) {
            $out[$n] = $this->start_date?->addDays($n - 1);
        }

        return $out;
    }

    public function invites(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TripInvite::class)->latest();
    }

    public function phases(): array
    {
        // o plano começa no dia em que a viagem foi criada
        return Phases::forTrip($this->start_date, $this->done ?? [], $this->created_at?->toImmutable()->startOfDay());
    }
}
