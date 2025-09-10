<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Driver;
use Illuminate\Database\Seeder;

class DriverSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companies = Company::active()->get();

        foreach ($companies as $company) {
            // Create 3-8 drivers per company
            $driverCount = rand(3, 8);

            // Most drivers are available
            Driver::factory($driverCount - 1)
                  ->available()
                  ->forCompany($company)
                  ->create();

            // One driver might be unavailable
            if (rand(1, 3) === 1) {
                Driver::factory(1)
                      ->unavailable()
                      ->forCompany($company)
                      ->create();
            }
        }

        // Create some drivers with expired licenses
        Driver::factory(3)->expiredLicense()->create();
    }
}
