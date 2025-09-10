<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $makes = ['Toyota', 'Ford', 'Mercedes', 'Volvo', 'Isuzu', 'Hyundai', 'Nissan'];
        $models = [
            'Toyota' => ['Hiace', 'Dyna', 'Coaster'],
            'Ford' => ['Transit', 'E-Series', 'F-150'],
            'Mercedes' => ['Sprinter', 'Vito', 'Actros'],
            'Volvo' => ['FH', 'FM', 'FL'],
            'Isuzu' => ['NPR', 'NQR', 'FVR'],
            'Hyundai' => ['H-100', 'Porter', 'Mighty'],
            'Nissan' => ['Urvan', 'Cabstar', 'Atlas']
        ];

        $make = fake()->randomElement($makes);
        $model = fake()->randomElement($models[$make]);
        $year = fake()->numberBetween(2015, 2024);

        return [
            'company_id' => Company::factory(),
            'make' => $make,
            'model' => $model,
            'year' => $year,
            'license_plate' => fake()->unique()->regexify('[A-Z]{3}-[0-9]{4}'),
            'vin' => fake()->unique()->regexify('[A-Z0-9]{17}'),
            'capacity' => fake()->randomElement([4, 6, 8, 12, 15, 20, 25, 30]),
            'fuel_type' => fake()->randomElement(['gasoline', 'diesel', 'electric', 'hybrid']),
            'is_available' => fake()->boolean(85), // 85% chance to be available
            'is_active' => fake()->boolean(95), // 95% chance to be active
        ];
    }

    /**
     * Vehicle with existing company
     */
    public function forCompany(Company $company): static
    {
        return $this->state(fn (array $attributes) => [
            'company_id' => $company->id,
        ]);
    }

    /**
     * Available vehicle
     */
    public function available(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_available' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Small vehicle (van)
     */
    public function van(): static
    {
        return $this->state(fn (array $attributes) => [
            'make' => 'Toyota',
            'model' => 'Hiace',
            'capacity' => fake()->randomElement([6, 8, 12]),
            'fuel_type' => 'gasoline',
        ]);
    }

    /**
     * Large vehicle (truck)
     */
    public function truck(): static
    {
        return $this->state(fn (array $attributes) => [
            'make' => fake()->randomElement(['Mercedes', 'Volvo', 'Isuzu']),
            'model' => fake()->randomElement(['Sprinter', 'FH', 'NPR']),
            'capacity' => fake()->randomElement([20, 25, 30]),
            'fuel_type' => 'diesel',
        ]);
    }
}
