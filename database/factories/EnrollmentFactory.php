<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\StudentProfile;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => StudentProfile::factory(),
            'plan_id' => Plan::factory(),
            'unit_id' => Unit::factory(),
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonth()->toDateString(),
            'price' => fake()->randomFloat(2, 80, 300),
            'status' => 'active',
            'payment_day' => 10,
        ];
    }
}
