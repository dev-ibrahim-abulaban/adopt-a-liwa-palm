<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SampleFarmSeeder::class);

        // Local demo accounts only. Real accounts: php artisan app:create-user
        if (app()->environment('local', 'testing')) {
            foreach (['team', 'family', 'keeper'] as $role) {
                User::updateOrCreate(['email' => "{$role}@example.test"], [
                    'name' => ucfirst($role).' (demo)',
                    'password' => 'password',
                    'role' => $role,
                ]);
            }
        }
    }
}
