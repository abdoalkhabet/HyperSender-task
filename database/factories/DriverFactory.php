<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Driver>
 */
class DriverFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'license_number' => 'LIC-' . fake()->unique()->numerify('######'),
            'license_expiry' => fake()->dateTimeBetween('+6 months', '+5 years'),
            'is_available' => fake()->boolean(80), // 80% chance to be available
            'is_active' => fake()->boolean(95), // 95% chance to be active
        ];
    }

    /**
     * Driver with existing company
     */
    public function forCompany(Company $company): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $company->id,
        ]);
    }

    /**
     * Available driver
     */
    public function available(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_available' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Unavailable driver
     */
    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_available' => false,
        ]);
    }

    /**
     * Driver with expired license
     */
    public function expiredLicense(): static
    {
        return $this->state(fn (array $attributes) => [
            'license_expiry' => fake()->dateTimeBetween('-1 year', '-1 day'),
            'is_available' => false,
        ]);
    }
}
