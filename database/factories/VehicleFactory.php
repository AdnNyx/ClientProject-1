<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\VehicleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = fake()->randomElement(VehicleCategory::cases());
        $config = $category->defaultConfiguration();

        return [
            'test_number' => strtoupper(fake()->unique()->bothify('JKT-######')),
            'plate_number' => strtoupper(fake()->unique()->bothify('B #### ??')),
            'chassis_number' => strtoupper(fake()->unique()->bothify('MHKA########?????')),
            'vehicle_category' => $category,
            'brand' => fake()->randomElement(['Toyota', 'Hino', 'Mitsubishi', 'Isuzu', 'Mercedes-Benz']),
            'model' => fake()->randomElement(['Avanza', 'Dutro 130 HD', 'Colt Diesel FE 74', 'Giga FVZ', 'OH 1626']),
            'manufacture_year' => fake()->numberBetween(2016, 2025),
            'axle_count' => $config['axle_count'],
            'tire_count' => $config['tire_count'],
        ];
    }
}
