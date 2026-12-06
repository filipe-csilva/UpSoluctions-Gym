<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeProfile>
 */
class EmployeeProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => UserRole::FINANCIAL]),
            'cpf' => fake()->unique()->numerify('###########'),
            'phone' => fake()->numerify('119########'),
        ];
    }
}
