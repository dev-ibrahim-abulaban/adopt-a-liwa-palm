<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;

/** An account the super admin adds by hand: a palm keeper, a farm owner or someone on the team. */
class CreateAccount
{
    /** @param array{name: string, email: string, phone: ?string, role: string, password: string} $data */
    public function __invoke(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => UserRole::from($data['role']),
            'password' => $data['password'],
        ]);
    }
}
