<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SampleFarmSeeder::class);

        // Find every palm on the satellite image. Needs the internet; run
        // php artisan palms:scan again later if it fails here.
        if (! app()->runningUnitTests()) {
            $this->command->call('palms:scan');
        }

        // Demo accounts and sample adoptions: locally, in tests, or on a demo host (DEMO_DATA=true).
        // Real accounts: php artisan app:create-user
        if (app()->environment('local', 'testing') || config('app.demo')) {
            $this->call(DemoSeeder::class);
        }
    }
}
