<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;

/** Só participantes enxergam a viagem; leitor não edita; só o dono apaga. */
class TripPolicy
{
    public function view(User $user, Trip $trip): bool
    {
        return $user->roleIn($trip) !== null;
    }

    public function update(User $user, Trip $trip): bool
    {
        return in_array($user->roleIn($trip), ['owner', 'editor'], true);
    }

    public function delete(User $user, Trip $trip): bool
    {
        return $user->roleIn($trip) === 'owner';
    }
}
