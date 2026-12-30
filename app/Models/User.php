<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /** Viagens em que o usuário participa (dono, editor ou leitor). */
    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class)->withPivot('role')->withTimestamps()->orderByDesc('trips.start_date');
    }

    /** Viagem aberta: a da sessão, se ainda for dele; senão a mais recente. */
    public function currentTrip(): ?Trip
    {
        $trips = $this->trips;

        return $trips->firstWhere('id', session('trip_id')) ?? $trips->first();
    }

    public function roleIn(Trip $trip): ?string
    {
        return $this->trips->firstWhere('id', $trip->id)?->pivot->role;
    }
}
