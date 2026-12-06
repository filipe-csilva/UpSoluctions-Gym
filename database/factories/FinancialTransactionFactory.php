<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\FinancialTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialTransaction>
 */
class FinancialTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'student_id' => fn (array $attributes): int => Enrollment::findOrFail($attributes['enrollment_id'])->student_id,
            'unit_id' => fn (array $attributes): int => Enrollment::findOrFail($attributes['enrollment_id'])->unit_id,
            'description' => 'Mensalidade',
            'amount' => fake()->randomFloat(2, 80, 300),
            'due_date' => today()->addDays(10)->toDateString(),
            'status' => 'pending',
            'transaction_type' => 'income',
            'cost_classification' => 'variable',
        ];
    }

    /**
     * Indicate that the transaction has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'paid', 'paid_at' => now(), 'payment_method' => 'pix']);
    }
}
