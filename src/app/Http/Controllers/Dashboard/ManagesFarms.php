<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\UserRole;
use App\Models\Farm;
use App\Models\Palm;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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

    /**
     * After a change: JSON for the "My farm" map (the message and the palm's
     * new status), otherwise a redirect with the message.
     *
     * @param  Closure(): RedirectResponse  $redirect
     */
    protected function done(Request $request, string $message, ?Palm $palm, Closure $redirect): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            $palm = $palm?->fresh();

            return response()->json(['message' => $message, 'palm' => $palm ? ['id' => $palm->id, 's' => $palm->status->value] : null]);
        }

        return $redirect()->with('status', $message);
    }
}
