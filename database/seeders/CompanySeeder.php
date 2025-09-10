<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create main companies
        $companies = [
            [
                'name' => 'Fast Track Logistics',
                'email' => 'info@fasttrack.com',
                'phone' => '+201234567890',
                'address' => 'Cairo, Egypt',
                'is_active' => true,
            ],
            [
                'name' => 'Egyptian Transport Solutions',
                'email' => 'contact@ets.com.eg',
                'phone' => '+201098765432',
                'address' => 'Alexandria, Egypt',
                'is_active' => true,
            ],
            [
                'name' => 'Delta Cargo Services',
                'email' => 'service@deltacargo.eg',
                'phone' => '+201555666777',
                'address' => 'Mansoura, Egypt',
                'is_active' => true,
            ]
        ];

        foreach ($companies as $company) {
            Company::create($company);
        }

        // Create additional random companies
        Company::factory(7)->create();

        // Create some inactive companies for testing
        Company::factory(2)->inactive()->create();
    }
}
