<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Trip;
use Illuminate\Database\Seeder;

class TripSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companies = Company::active()->get();

        foreach ($companies as $company) {
            $drivers = $company->drivers()->available()->get();
            $vehicles = $company->vehicles()->available()->get();

            if ($drivers->isEmpty() || $vehicles->isEmpty()) {
                continue;
            }

            // Create various types of trips
            $this->createTripsForCompany($company, $drivers, $vehicles);
        }

        // Create some additional random trips
        Trip::factory(50)->create();
    }

    private function createTripsForCompany($company, $drivers, $vehicles)
    {
        // Completed trips (last month)
        for ($i = 0; $i < rand(10, 20); $i++) {
            Trip::factory()
                ->completed()
                ->forCompany(
                    $company,
                    $drivers->random(),
                    $vehicles->random()
                )
                ->create();
        }

        // This month's completed trips
        for ($i = 0; $i < rand(5, 15); $i++) {
            Trip::factory()
                ->thisMonth()
                ->completed()
                ->forCompany(
                    $company,
                    $drivers->random(),
                    $vehicles->random()
                )
                ->create();
        }

        // Current in-progress trips (1-3 per company)
        for ($i = 0; $i < rand(1, 3); $i++) {
            Trip::factory()
                ->inProgress()
                ->forCompany(
                    $company,
                    $drivers->random(),
                    $vehicles->random()
                )
                ->create();
        }

        // Scheduled future trips
        for ($i = 0; $i < rand(3, 8); $i++) {
            Trip::factory()
                ->scheduled()
                ->forCompany(
                    $company,
                    $drivers->random(),
                    $vehicles->random()
                )
                ->create();
        }

        // Today's trips
        for ($i = 0; $i < rand(2, 5); $i++) {
            Trip::factory()
                ->today()
                ->forCompany(
                    $company,
                    $drivers->random(),
                    $vehicles->random()
                )
                ->create();
        }
    }
}
