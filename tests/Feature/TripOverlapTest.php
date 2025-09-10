<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripOverlapTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected Driver $driver;
    protected Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        // إنشاء البيانات الأساسية للاختبار
        $this->company = Company::factory()->create();
        $this->driver = Driver::factory()->forCompany($this->company)->create();
        $this->vehicle = Vehicle::factory()->forCompany($this->company)->create();
    }

    public function test_can_create_trip_without_overlap(): void
    {
        // ترتيب: إنشاء رحلة
        $startTime = Carbon::now()->addDays(1);
        $endTime = $startTime->copy()->addHours(2);

        $trip = Trip::create([
            'company_id' => $this->company->id,
            'driver_id' => $this->driver->id,
            'vehicle_id' => $this->vehicle->id,
            'origin' => 'Cairo',
            'destination' => 'Alexandria',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // تأكيد: الرحلة اتعملت بنجاح
        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'driver_id' => $this->driver->id,
            'vehicle_id' => $this->vehicle->id,
        ]);
    }

    public function test_prevents_driver_overlap(): void
    {
        // ترتيب: إنشاء رحلة موجودة
        $existingStartTime = Carbon::now()->addDays(1);
        $existingEndTime = $existingStartTime->copy()->addHours(2);

        Trip::create([
            'company_id' => $this->company->id,
            'driver_id' => $this->driver->id,
            'vehicle_id' => $this->vehicle->id,
            'origin' => 'Cairo',
            'destination' => 'Alexandria',
            'start_time' => $existingStartTime,
            'end_time' => $existingEndTime,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // إنشاء عربية أخرى
        $anotherVehicle = Vehicle::factory()->forCompany($this->company)->create();

        // تجربة: محاولة إنشاء رحلة متداخلة مع نفس السائق
        $overlapStartTime = $existingStartTime->copy()->addMinutes(30);
        $overlapEndTime = $overlapStartTime->copy()->addHours(2);

        $hasOverlap = Trip::hasOverlappingTrip(
            $this->driver->id,
            $anotherVehicle->id,
            $overlapStartTime,
            $overlapEndTime
        );

        // تأكيد: يجب أن يكتشف التداخل
        $this->assertTrue($hasOverlap, 'Should detect driver overlap');
    }

    public function test_prevents_vehicle_overlap(): void
    {
        // ترتيب: إنشاء رحلة موجودة
        $existingStartTime = Carbon::now()->addDays(1);
        $existingEndTime = $existingStartTime->copy()->addHours(2);

        Trip::create([
            'company_id' => $this->company->id,
            'driver_id' => $this->driver->id,
            'vehicle_id' => $this->vehicle->id,
            'origin' => 'Cairo',
            'destination' => 'Alexandria',
            'start_time' => $existingStartTime,
            'end_time' => $existingEndTime,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // إنشاء سائق آخر
        $anotherDriver = Driver::factory()->forCompany($this->company)->create();

        // تجربة: محاولة إنشاء رحلة متداخلة مع نفس العربية
        $overlapStartTime = $existingStartTime->copy()->addMinutes(30);
        $overlapEndTime = $overlapStartTime->copy()->addHours(2);

        $hasOverlap = Trip::hasOverlappingTrip(
            $anotherDriver->id,
            $this->vehicle->id,
            $overlapStartTime,
            $overlapEndTime
        );

        // تأكيد: يجب أن يكتشف التداخل
        $this->assertTrue($hasOverlap, 'Should detect vehicle overlap');
    }

    public function test_allows_non_overlapping_trips(): void
    {
        // ترتيب: إنشاء رحلة موجودة
        $existingStartTime = Carbon::now()->addDays(1);
        $existingEndTime = $existingStartTime->copy()->addHours(2);

        Trip::create([
            'company_id' => $this->company->id,
            'driver_id' => $this->driver->id,
            'vehicle_id' => $this->vehicle->id,
            'origin' => 'Cairo',
            'destination' => 'Alexandria',
            'start_time' => $existingStartTime,
            'end_time' => $existingEndTime,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // تجربة: إنشاء رحلة بعد انتهاء الرحلة الموجودة
        $newStartTime = $existingEndTime->copy()->addMinutes(30);
        $newEndTime = $newStartTime->copy()->addHours(2);

        $hasOverlap = Trip::hasOverlappingTrip(
            $this->driver->id,
            $this->vehicle->id,
            $newStartTime,
            $newEndTime
        );

        // تأكيد: يجب ألا يكتشف تداخل
        $this->assertFalse($hasOverlap, 'Should not detect overlap for non-overlapping times');
    }

    public function test_ignores_completed_trips(): void
    {
        // ترتيب: إنشاء رحلة مكتملة
        $completedStartTime = Carbon::now()->addDays(1);
        $completedEndTime = $completedStartTime->copy()->addHours(2);

        Trip::create([
            'company_id' => $this->company->id,
            'driver_id' => $this->driver->id,
            'vehicle_id' => $this->vehicle->id,
            'origin' => 'Cairo',
            'destination' => 'Alexandria',
            'start_time' => $completedStartTime,
            'end_time' => $completedEndTime,
            'status' => Trip::STATUS_COMPLETED, // مكتملة
        ]);

        // تجربة: إنشاء رحلة في نفس الوقت
        $hasOverlap = Trip::hasOverlappingTrip(
            $this->driver->id,
            $this->vehicle->id,
            $completedStartTime,
            $completedEndTime
        );

        // تأكيد: يجب ألا يكتشف تداخل مع الرحلات المكتملة
        $this->assertFalse($hasOverlap, 'Should ignore completed trips');
    }

    public function test_driver_availability_check(): void
    {
        // تجربة: فحص توفر السائق
        $startTime = Carbon::now()->addDays(1);
        $endTime = $startTime->copy()->addHours(2);

        $isAvailable = $this->driver->isAvailableForTrip($startTime, $endTime);

        // تأكيد: السائق متوفر
        $this->assertTrue($isAvailable, 'Driver should be available for new trip');

        // إنشاء رحلة للسائق
        Trip::create([
            'company_id' => $this->company->id,
            'driver_id' => $this->driver->id,
            'vehicle_id' => $this->vehicle->id,
            'origin' => 'Cairo',
            'destination' => 'Alexandria',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => Trip::STATUS_SCHEDULED,
        ]);

        // تجربة: فحص التوفر مرة أخرى
        $overlapStart = $startTime->copy()->addMinutes(30);
        $overlapEnd = $overlapStart->copy()->addHours(2);

        $isAvailableAfter = $this->driver->isAvailableForTrip($overlapStart, $overlapEnd);

        // تأكيد: السائق غير متوفر
        $this->assertFalse($isAvailableAfter, 'Driver should not be available during existing trip');
    }
}
