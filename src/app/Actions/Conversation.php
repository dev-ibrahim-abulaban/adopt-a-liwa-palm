<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who may read and write a farm-adopter conversation: the farm's owner and
 * the adopter, and only once the adopter has a palm on that farm.
 */
class Conversation
{
    public static function allows(User $user, Farm $farm, User $adopter): bool
    {
        $isParty = $user->id === $adopter->id || $user->id === $farm->owner_id;

        return $isParty && Adoption::query()
            ->where('adopter_id', $adopter->id)
            ->whereHas('palm', fn (Builder $q) => $q->where('farm_id', $farm->id))
            ->exists();
    }

    /** @return Builder<Message> */
    public static function messages(Farm $farm, User $adopter): Builder
    {
        return Message::query()->where('farm_id', $farm->id)->where('adopter_id', $adopter->id)->with('palm');
    }

    /**
     * Every conversation the user is part of, newest first: a farm owner has
     * one per adopter on their farms, an adopter one per farm they adopted on.
     *
     * @return Collection<int, array{farm: Farm, adopter: User, with: ?User, last: ?Message, unread: int, palms: int}>
     */
    public static function inbox(User $user): Collection
    {
        $pairs = Adoption::query()
            ->join('palms', 'palms.id', '=', 'adoptions.palm_id')
            ->whereNotNull('adoptions.adopter_id')
            ->where('adoptions.payment_status', '!=', PaymentStatus::Cancelled)
            ->when($user->role === UserRole::Adopter,
                fn ($q) => $q->where('adoptions.adopter_id', $user->id),
                fn ($q) => $q->whereIn('palms.farm_id', $user->farms()->select('id')))
            ->groupBy('palms.farm_id', 'adoptions.adopter_id')
            ->selectRaw('palms.farm_id as farm_id, adoptions.adopter_id as adopter_id, count(*) as palms')
            ->get();

        if ($pairs->isEmpty()) {
            return collect();
        }

        $farms = Farm::with('owner')->findMany($pairs->pluck('farm_id'))->keyBy('id');
        $adopters = User::findMany($pairs->pluck('adopter_id'))->keyBy('id');

        return $pairs->map(function ($pair) use ($farms, $adopters, $user) {
            $farm = $farms[$pair->farm_id];
            $adopter = $adopters[$pair->adopter_id];
            $messages = static::messages($farm, $adopter);

            return [
                'farm' => $farm,
                'adopter' => $adopter,
                'with' => $user->id === $adopter->id ? $farm->owner : $adopter,
                'last' => (clone $messages)->latest('id')->first(),
                'unread' => (clone $messages)->whereNull('read_at')->where('sender_id', '!=', $user->id)->count(),
                'palms' => (int) $pair->palms,
            ];
        })->sortByDesc(fn ($c) => $c['last']?->id ?? 0)->values();
    }

    /** Marks the other side's messages as read. */
    public static function markRead(Farm $farm, User $adopter, User $reader): void
    {
        static::messages($farm, $adopter)
            ->whereNull('read_at')
            ->where(fn (Builder $q) => $q->whereNull('sender_id')->orWhere('sender_id', '!=', $reader->id))
            ->update(['read_at' => now()]);
    }
}
