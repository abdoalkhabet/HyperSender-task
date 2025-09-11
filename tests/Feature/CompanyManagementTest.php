<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_company(): void
    {
        $companyData = [
            'name' => 'Test Transport Company',
            'email' => 'test@transport.com',
            'phone' => '+1234567890',
            'address' => '123 Business Street',
            'is_active' => true,
        ];

        $company = Company::create($companyData);

        $this->assertNotNull($company->id);
        $this->assertEquals($companyData['name'], $company->name);
        $this->assertEquals($companyData['email'], $company->email);
        $this->assertTrue($company->is_active);

        $this->assertDatabaseHas('companies', [
            'name' => $companyData['name'],
            'email' => $companyData['email'],
        ]);
    }

    public function test_company_has_relationships(): void
    {
        $company = Company::factory()->create();

        $drivers = Driver::factory(3)->forCompany($company)->create();
        $vehicles = Vehicle::factory(2)->forCompany($company)->create();
        $trips = Trip::factory(5)->forCompany($company)->create();

        $company->refresh();

        $this->assertCount(3, $company->drivers);
        $this->assertCount(2, $company->vehicles);
        $this->assertCount(5, $company->trips);

        foreach ($company->drivers as $driver) {
            $this->assertEquals($company->id, $driver->company_id);
        }
    }

    public function test_active_company_scope(): void
    {
        Company::factory(3)->active()->create();
        Company::factory(2)->inactive()->create();

        $activeCompanies = Company::active()->get();

        $this->assertCount(3, $activeCompanies);

        foreach ($activeCompanies as $company) {
            $this->assertTrue($company->is_active);
        }
    }

    public function test_company_statistics_accessors(): void
    {
        $company = Company::factory()->create();

        Driver::factory(2)->available()->forCompany($company)->create();
        Driver::factory(3)->forCompany($company)->state(['is_available' => false])->create();

        Vehicle::factory(3)->available()->forCompany($company)->create();
        Vehicle::factory(1)->forCompany($company)->state(['is_available' => false])->create();

        Trip::factory(2)->forCompany($company)->state(['status' => Trip::STATUS_SCHEDULED])->create();
        Trip::factory(3)->forCompany($company)->state(['status' => Trip::STATUS_COMPLETED])->create();

        $company->refresh();

        $this->assertEquals(2, $company->getAvailableDriversCountAttribute());
        $this->assertEquals(3, $company->getAvailableVehiclesCountAttribute());
        $this->assertEquals(2, $company->getActiveTripsCountAttribute());
    }

    public function test_company_email_must_be_unique(): void
    {
        Company::factory()->create(['email' => 'test@company.com']);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Company::factory()->create(['email' => 'test@company.com']);
    }

    public function test_deactivating_company_affects_operations(): void
    {
        $company = Company::factory()->active()->create();
        $drivers = Driver::factory(2)->available()->forCompany($company)->create();
        $vehicles = Vehicle::factory(2)->available()->forCompany($company)->create();

        $this->assertTrue($company->is_active);
        $this->assertCount(1, Company::active()->get());

        $company->update(['is_active' => false]);

        $this->assertFalse($company->fresh()->is_active);
        $this->assertCount(0, Company::active()->get());
    }

    public function test_company_deletion_cascades(): void
    {
        $company = Company::factory()->create();
        $drivers = Driver::factory(2)->forCompany($company)->create();
        $vehicles = Vehicle::factory(2)->forCompany($company)->create();
        $trips = Trip::factory(3)->forCompany($company)->create();

        $this->assertCount(2, $company->drivers);
        $this->assertCount(2, $company->vehicles);
        $this->assertCount(3, $company->trips);

        $companyId = $company->id;

        $company->delete();

        $this->assertDatabaseMissing('companies', ['id' => $companyId]);

        $this->assertCount(0, Driver::where('company_id', $companyId)->get());
        $this->assertCount(0, Vehicle::where('company_id', $companyId)->get());
        $this->assertCount(0, Trip::where('company_id', $companyId)->get());
    }
}
