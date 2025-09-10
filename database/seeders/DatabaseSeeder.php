<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user for testing
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
        ]);

        // Run seeders in correct order (important for foreign keys)
        $this->call([
            CompanySeeder::class,
            DriverSeeder::class,
            VehicleSeeder::class,
            DriverVehicleSeeder::class, // After both Driver and Vehicle
            TripSeeder::class, // Last because it depends on all others
        ]);
    }
}
