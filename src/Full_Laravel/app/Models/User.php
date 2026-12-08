<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * The team (super admin), farm owners, palm keepers and adopters sign in.
 * Visitors can still adopt without an account. Accounts are made by hand:
 * `php artisan app:create-user`.
 */
#[Fillable(['name', 'email', 'phone', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role instanceof UserRole && $this->role->usesAdminPanel();
    }

    /** Farms this user owns. */
    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class, 'owner_id');
    }

    /** Palms this user adopted with their account. */
    /** Plot claims sent from the dashboard, newest first. */
    public function farmRequests(): HasMany
    {
        return $this->hasMany(FarmRequest::class)->latest('id');
    }

    public function adoptions(): HasMany
    {
        return $this->hasMany(Adoption::class, 'adopter_id');
    }

    /** Messages waiting for this user, on their farms or about their palms. */
    public function unreadMessages(): int
    {
        return Message::query()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $this->id)
            ->where(fn ($q) => $q->where('adopter_id', $this->id)->orWhereIn('farm_id', $this->farms()->select('id')))
            ->count();
    }

    public function isTeam(): bool
    {
        return $this->role === UserRole::Team;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/u', trim($this->name)))
            ->map(fn (string $word) => preg_replace('/[^\p{L}\p{N}]/u', '', $word))
            ->filter()->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isKeeper(): bool
    {
        return $this->role === UserRole::Keeper;
    }
}
