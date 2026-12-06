<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeacherProfile>
 */
class TeacherProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => UserRole::TEACHER]),
            'cpf' => fake()->unique()->numerify('###########'),
            'phone' => fake()->numerify('119########'),
            'active' => true,
        ];
    }
}
