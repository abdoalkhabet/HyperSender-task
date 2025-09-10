<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Trip>
 */
class TripFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cities = [
            'القاهرة', 'الجيزة', 'الإسكندرية', 'شبرا الخيمة', 'بورسعيد',
            'السويس', 'الأقصر', 'المنصورة', 'طنطا', 'أسيوط', 'الفيوم',
            'الزقازيق', 'دمياط', 'أسوان', 'المنيا', 'بني سويف', 'قنا',
            'سوهاج', 'كفر الشيخ', 'البحيرة'
        ];

        $startTime = fake()->dateTimeBetween('-30 days', '+30 days');
        $duration = fake()->numberBetween(60, 480); // 1-8 hours
        $endTime = Carbon::parse($startTime)->addMinutes($duration);

        $distance = fake()->numberBetween(50, 800); // 50-800 km
        $estimatedDuration = $duration + fake()->numberBetween(-15, 30); // slight variation

        return [
            'company_id' => Company::factory(),
            'driver_id' => Driver::factory(),
            'vehicle_id' => Vehicle::factory(),
            'origin' => fake()->randomElement($cities),
            'destination' => fake()->randomElement($cities),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'estimated_duration' => $estimatedDuration,
            'actual_duration' => fake()->boolean(70) ? $duration : null, // 70% have actual duration
            'distance' => $distance,
            'status' => fake()->randomElement([
                Trip::STATUS_SCHEDULED,
                Trip::STATUS_IN_PROGRESS,
                Trip::STATUS_COMPLETED,
                Trip::STATUS_CANCELLED
            ]),
            'notes' => fake()->boolean(30) ? fake()->sentence() : null, // 30% have notes
        ];
    }

    /**
     * Trip for existing company, driver, and vehicle
     */
    public function forCompany(Company $company, Driver $driver = null, Vehicle $vehicle = null): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $company->id,
            'driver_id' => $driver?->id ?? Driver::factory()->forCompany($company),
            'vehicle_id' => $vehicle?->id ?? Vehicle::factory()->forCompany($company),
        ]);
    }

    /**
     * Scheduled trip (future)
     */
    public function scheduled(): static
    {
        $startTime = fake()->dateTimeBetween('+1 hour', '+7 days');
        $duration = fake()->numberBetween(60, 480);

        return $this->state(fn (array $attributes) => [
            'start_time' => $startTime,
            'end_time' => Carbon::parse($startTime)->addMinutes($duration),
            'status' => Trip::STATUS_SCHEDULED,
            'actual_duration' => null,
        ]);
    }

    /**
     * In progress trip
     */
    public function inProgress(): static
    {
        $startTime = fake()->dateTimeBetween('-2 hours', 'now');
        $duration = fake()->numberBetween(60, 480);

        return $this->state(fn (array $attributes) => [
            'start_time' => $startTime,
            'end_time' => Carbon::parse($startTime)->addMinutes($duration),
            'status' => Trip::STATUS_IN_PROGRESS,
            'actual_duration' => null,
        ]);
    }

    /**
     * Completed trip
     */
    public function completed(): static
    {
        $startTime = fake()->dateTimeBetween('-30 days', '-1 hour');
        $duration = fake()->numberBetween(60, 480);

        return $this->state(fn (array $attributes) => [
            'start_time' => $startTime,
            'end_time' => Carbon::parse($startTime)->addMinutes($duration),
            'status' => Trip::STATUS_COMPLETED,
            'actual_duration' => $duration + fake()->numberBetween(-30, 60),
        ]);
    }

    /**
     * Today's trips
     */
    public function today(): static
    {
        $startTime = fake()->dateTimeBetween('today', 'today +23 hours');
        $duration = fake()->numberBetween(60, 480);

        return $this->state(fn (array $attributes) => [
            'start_time' => $startTime,
            'end_time' => Carbon::parse($startTime)->addMinutes($duration),
        ]);
    }

    /**
     * This month's trips
     */
    public function thisMonth(): static
    {
        $startTime = fake()->dateTimeBetween('first day of this month', 'last day of this month');
        $duration = fake()->numberBetween(60, 480);

        return $this->state(fn (array $attributes) => [
            'start_time' => $startTime,
            'end_time' => Carbon::parse($startTime)->addMinutes($duration),
        ]);
    }
}
