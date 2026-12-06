<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Unidade '.fake()->unique()->city(),
            'code' => strtoupper(fake()->unique()->bothify('UN-####')),
            'phone' => fake()->numerify('119########'),
            'email' => fake()->safeEmail(),
            'city' => fake()->city(),
            'state' => 'SP',
            'active' => true,
        ];
    }

    /**
     * Indicate that the unit is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['active' => false]);
    }
}
