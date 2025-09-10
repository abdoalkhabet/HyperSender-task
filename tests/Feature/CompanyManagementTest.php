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
        // ترتيب: بيانات الشركة
        $companyData = [
            'name' => 'Test Transport Company',
            'email' => 'test@transport.com',
            'phone' => '+1234567890',
            'address' => '123 Business Street',
            'is_active' => true,
        ];

        // تجربة: إنشاء الشركة
        $company = Company::create($companyData);

        // تأكيد: الشركة تم إنشاؤها بنجاح
        $this->assertNotNull($company->id);
        $this->assertEquals($companyData['name'], $company->name);
        $this->assertEquals($companyData['email'], $company->email);
        $this->assertTrue($company->is_active);

        // تأكيد: الشركة موجودة في قاعدة البيانات
        $this->assertDatabaseHas('companies', [
            'name' => $companyData['name'],
            'email' => $companyData['email'],
        ]);
    }

    public function test_company_has_relationships(): void
    {
        // ترتيب: إنشاء شركة مع علاقات
        $company = Company::factory()->create();

        $drivers = Driver::factory(3)->forCompany($company)->create();
        $vehicles = Vehicle::factory(2)->forCompany($company)->create();
        $trips = Trip::factory(5)->forCompany($company)->create();

        // إعادة تحميل العلاقات
        $company->refresh();

        // تأكيد: العلاقات تعمل صحيح
        $this->assertCount(3, $company->drivers);
        $this->assertCount(2, $company->vehicles);
        $this->assertCount(5, $company->trips);

        // تأكيد: الـ drivers ينتموا للشركة
        foreach ($company->drivers as $driver) {
            $this->assertEquals($company->id, $driver->company_id);
        }
    }

    public function test_active_company_scope(): void
    {
        // ترتيب: إنشاء شركات نشطة وغير نشطة
        Company::factory(3)->active()->create();
        Company::factory(2)->inactive()->create();

        // تجربة: جلب الشركات النشطة فقط
        $activeCompanies = Company::active()->get();

        // تأكيد: فقط الشركات النشطة تم جلبها
        $this->assertCount(3, $activeCompanies);

        foreach ($activeCompanies as $company) {
            $this->assertTrue($company->is_active);
        }
    }

    public function test_company_statistics_accessors(): void
    {
        // ترتيب: إنشاء شركة
        $company = Company::factory()->create();

        // إنشاء سائقين (2 متوفرين، 3 غير متوفرين)
        Driver::factory(2)->available()->forCompany($company)->create();
        Driver::factory(3)->forCompany($company)->state(['is_available' => false])->create();

        // إنشاء عربيات (3 متوفرة، 1 غير متوفرة)
        Vehicle::factory(3)->available()->forCompany($company)->create();
        Vehicle::factory(1)->forCompany($company)->state(['is_available' => false])->create();

        // إنشاء رحلات (2 نشطة، 3 مكتملة)
        Trip::factory(2)->forCompany($company)->state(['status' => Trip::STATUS_SCHEDULED])->create();
        Trip::factory(3)->forCompany($company)->state(['status' => Trip::STATUS_COMPLETED])->create();

        // إعادة تحميل الشركة مع العلاقات
        $company->refresh();

        // تأكيد: الإحصائيات صحيحة
        $this->assertEquals(2, $company->getAvailableDriversCountAttribute());
        $this->assertEquals(3, $company->getAvailableVehiclesCountAttribute());
        $this->assertEquals(2, $company->getActiveTripsCountAttribute());
    }

    public function test_company_email_must_be_unique(): void
    {
        // ترتيب: إنشاء شركة
        Company::factory()->create(['email' => 'test@company.com']);

        // تجربة وتأكيد: محاولة إنشاء شركة بنفس الإيميل
        $this->expectException(\Illuminate\Database\QueryException::class);

        Company::factory()->create(['email' => 'test@company.com']);
    }

    public function test_deactivating_company_affects_operations(): void
    {
        // ترتيب: إنشاء شركة نشطة مع سائقين وعربيات
        $company = Company::factory()->active()->create();
        $drivers = Driver::factory(2)->available()->forCompany($company)->create();
        $vehicles = Vehicle::factory(2)->available()->forCompany($company)->create();

        // تأكيد: الشركة والموارد نشطة
        $this->assertTrue($company->is_active);
        $this->assertCount(1, Company::active()->get()); // فقط شركة واحدة في هذا الاختبار

        // تجربة: إلغاء تفعيل الشركة
        $company->update(['is_active' => false]);

        // تأكيد: الشركة لم تعد في النشطة
        $this->assertFalse($company->fresh()->is_active);
        $this->assertCount(0, Company::active()->get()); // لا توجد شركات نشطة الآن
    }

    public function test_company_deletion_cascades(): void
    {
        // ترتيب: إنشاء شركة مع بيانات مرتبطة
        $company = Company::factory()->create();
        $drivers = Driver::factory(2)->forCompany($company)->create();
        $vehicles = Vehicle::factory(2)->forCompany($company)->create();
        $trips = Trip::factory(3)->forCompany($company)->create();

        // تأكيد: البيانات موجودة
        $this->assertCount(2, $company->drivers);
        $this->assertCount(2, $company->vehicles);
        $this->assertCount(3, $company->trips);

        $companyId = $company->id;

        // تجربة: حذف الشركة
        $company->delete();

        // تأكيد: الشركة تم حذفها
        $this->assertDatabaseMissing('companies', ['id' => $companyId]);

        // تأكيد: البيانات المرتبطة تم حذفها (cascade)
        $this->assertCount(0, Driver::where('company_id', $companyId)->get());
        $this->assertCount(0, Vehicle::where('company_id', $companyId)->get());
        $this->assertCount(0, Trip::where('company_id', $companyId)->get());
    }
}
