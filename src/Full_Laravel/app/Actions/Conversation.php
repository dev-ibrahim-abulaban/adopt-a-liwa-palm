<?php

namespace App\Actions;

use App\Models\Adoption;
use App\Models\Farm;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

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

    /** Marks the other side's messages as read. */
    public static function markRead(Farm $farm, User $adopter, User $reader): void
    {
        static::messages($farm, $adopter)
            ->whereNull('read_at')
            ->where(fn (Builder $q) => $q->whereNull('sender_id')->orWhere('sender_id', '!=', $reader->id))
            ->update(['read_at' => now()]);
    }
}
