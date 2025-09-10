<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class DriverVehicleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companies = Company::active()->get();

        foreach ($companies as $company) {
            $drivers = $company->drivers()->active()->get();
            $vehicles = $company->vehicles()->active()->get();

            foreach ($drivers as $driver) {
                // Each driver can operate 1-3 vehicles
                $vehicleCount = rand(1, min(3, $vehicles->count()));
                $selectedVehicles = $vehicles->random($vehicleCount);

                $driver->vehicles()->attach($selectedVehicles->pluck('id'));
            }
        }
    }
}
