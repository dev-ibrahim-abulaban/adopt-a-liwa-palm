<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateUser extends Command
{
    protected $signature = 'app:create-user';

    protected $description = 'Create a family, keeper or team account for the admin panel';

    public function handle(): int
    {
        $name = text('Name', required: true);
        $email = text('Email', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email.');
        $role = select('Role', collect(UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->value])->all());
        $secret = password('Password (at least 12 characters)', required: true, validate: fn ($v) => strlen($v) >= 12 ? null : 'Use at least 12 characters.');

        User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $secret, 'role' => $role]);
        $this->info("Account ready: {$email} ({$role}). Sign in at /admin.");

        return self::SUCCESS;
    }
}
