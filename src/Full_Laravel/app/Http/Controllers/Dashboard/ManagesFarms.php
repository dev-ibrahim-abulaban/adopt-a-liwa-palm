<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\UserRole;
use App\Models\Farm;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who manages which farm: the super admin every farm on the map, a farm
 * owner only their own farms.
 */
trait ManagesFarms
{
    protected function onlyFor(User $user, UserRole ...$roles): void
    {
        abort_unless($user->hasRole(...$roles), 403);
    }

    /** The farms this user manages. */
    protected function managedFarms(User $user): Builder
    {
        $this->onlyFor($user, UserRole::Team, UserRole::Family);

        return Farm::query()->onMap()
            ->when(! $user->isTeam(), fn ($q) => $q->where('owner_id', $user->id))
            ->orderBy('id');
    }

    protected function authorizeFarm(User $user, ?Farm $farm): void
    {
        abort_unless($farm && ($user->isTeam() || ($user->role === UserRole::Family && $farm->owner_id === $user->id)), 403);
    }

    /** Limits a query on a model with farm_id (or through a relation) to the user's farms. */
    protected function scopeToFarms(Builder $query, User $user, string $relation = ''): Builder
    {
        if ($user->isTeam()) {
            return $query;
        }
        $ids = $this->managedFarms($user)->pluck('id');

        return $relation === ''
            ? $query->whereIn('farm_id', $ids)
            : $query->whereHas($relation, fn ($q) => $q->whereIn('farm_id', $ids));
    }
}
