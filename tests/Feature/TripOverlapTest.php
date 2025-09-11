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

        $this->company = Company::factory()->create();
        $this->driver = Driver::factory()->forCompany($this->company)->create();
        $this->vehicle = Vehicle::factory()->forCompany($this->company)->create();
    }

    public function test_can_create_trip_without_overlap(): void
    {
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

        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'driver_id' => $this->driver->id,
            'vehicle_id' => $this->vehicle->id,
        ]);
    }

    public function test_prevents_driver_overlap(): void
    {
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

        $anotherVehicle = Vehicle::factory()->forCompany($this->company)->create();

        $overlapStartTime = $existingStartTime->copy()->addMinutes(30);
        $overlapEndTime = $overlapStartTime->copy()->addHours(2);

        $hasOverlap = Trip::hasOverlappingTrip(
            $this->driver->id,
            $anotherVehicle->id,
            $overlapStartTime,
            $overlapEndTime
        );

        $this->assertTrue($hasOverlap, 'Should detect driver overlap');
    }

    public function test_prevents_vehicle_overlap(): void
    {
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

        $anotherDriver = Driver::factory()->forCompany($this->company)->create();

        $overlapStartTime = $existingStartTime->copy()->addMinutes(30);
        $overlapEndTime = $overlapStartTime->copy()->addHours(2);

        $hasOverlap = Trip::hasOverlappingTrip(
            $anotherDriver->id,
            $this->vehicle->id,
            $overlapStartTime,
            $overlapEndTime
        );

        $this->assertTrue($hasOverlap, 'Should detect vehicle overlap');
    }

    public function test_allows_non_overlapping_trips(): void
    {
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

        $newStartTime = $existingEndTime->copy()->addMinutes(30);
        $newEndTime = $newStartTime->copy()->addHours(2);

        $hasOverlap = Trip::hasOverlappingTrip(
            $this->driver->id,
            $this->vehicle->id,
            $newStartTime,
            $newEndTime
        );

        $this->assertFalse($hasOverlap, 'Should not detect overlap for non-overlapping times');
    }

    public function test_ignores_completed_trips(): void
    {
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
            'status' => Trip::STATUS_COMPLETED,
        ]);

        $hasOverlap = Trip::hasOverlappingTrip(
            $this->driver->id,
            $this->vehicle->id,
            $completedStartTime,
            $completedEndTime
        );

        $this->assertFalse($hasOverlap, 'Should ignore completed trips');
    }

    public function test_driver_availability_check(): void
    {
        $startTime = Carbon::now()->addDays(1);
        $endTime = $startTime->copy()->addHours(2);

        $isAvailable = $this->driver->isAvailableForTrip($startTime, $endTime);

        $this->assertTrue($isAvailable, 'Driver should be available for new trip');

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

        $overlapStart = $startTime->copy()->addMinutes(30);
        $overlapEnd = $overlapStart->copy()->addHours(2);

        $isAvailableAfter = $this->driver->isAvailableForTrip($overlapStart, $overlapEnd);

        $this->assertFalse($isAvailableAfter, 'Driver should not be available during existing trip');
    }
}
