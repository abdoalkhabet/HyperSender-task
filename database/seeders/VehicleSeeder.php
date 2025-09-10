<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companies = Company::active()->get();

        foreach ($companies as $company) {
            // Create 2-6 vehicles per company
            $vehicleCount = rand(2, 6);

            // Mix of vans and trucks
            $vanCount = ceil($vehicleCount * 0.6); // 60% vans
            $truckCount = $vehicleCount - $vanCount;

            // Create vans
            Vehicle::factory($vanCount)
                   ->van()
                   ->available()
                   ->forCompany($company)
                   ->create();

            // Create trucks
            Vehicle::factory($truckCount)
                   ->truck()
                   ->available()
                   ->forCompany($company)
                   ->create();

            // Some vehicles might be unavailable
            if (rand(1, 4) === 1) {
                Vehicle::factory(1)
                       ->forCompany($company)
                       ->state(['is_available' => false])
                       ->create();
            }
        }
    }
}
