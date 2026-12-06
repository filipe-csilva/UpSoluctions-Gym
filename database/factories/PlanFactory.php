<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Plano '.fake()->unique()->word(),
            'duration_months' => 1,
            'installments' => 1,
            'price' => fake()->randomFloat(2, 80, 300),
            'active' => true,
        ];
    }
}
