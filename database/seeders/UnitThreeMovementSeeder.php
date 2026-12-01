<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\FinancialTransaction;
use App\Models\Plan;
use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UnitThreeMovementSeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::findOrFail(3);
        $periodStart = today()->subYears(2)->startOfMonth();
        $periodEnd = $periodStart->copy()->addMonths(36)->subDay();

        DB::transaction(function () use ($unit, $periodStart, $periodEnd): void {
            $teacher = $this->teacher($unit);
            $students = $this->students($unit);
            $plans = $this->plans();

            foreach ($students as $index => $student) {
                $plan = $plans[$index % $plans->count()];
                $enrollment = Enrollment::firstOrCreate(
                    ['student_id' => $student->id, 'plan_id' => $plan->id, 'unit_id' => $unit->id, 'start_date' => $periodStart->toDateString()],
                    ['end_date' => $periodEnd, 'price' => $plan->price, 'status' => 'active', 'payment_day' => 10 + ($index % 10), 'notes' => 'Movimentação de teste da unidade 3.'],
                );

                for ($month = 0; $month < 36; $month++) {
                    $dueDate = $periodStart->copy()->addMonths($month)->day(10 + ($index % 10));
                    $future = $dueDate->isFuture();
                    $overdue = ! $future && $month % 8 === 0;
                    $status = $future ? 'pending' : ($overdue ? 'overdue' : 'paid');

                    $this->transaction($enrollment, $student, $unit, $dueDate, 'Mensalidade de teste - '.$plan->name, (float) $plan->price, $status);
                    Attendance::firstOrCreate(
                        ['student_id' => $student->id, 'date' => $dueDate->copy()->day(15)->toDateString()],
                        ['unit_id' => $unit->id, 'registered_by' => $teacher->id, 'entry_time' => '07:00:00', 'exit_time' => '08:00:00', 'type' => 'regular', 'notes' => 'Presença de teste da unidade 3.'],
                    );
                }
            }

            $firstEnrollment = Enrollment::query()->where('unit_id', $unit->id)->oldest('id')->firstOrFail();
            $firstStudent = StudentProfile::findOrFail($firstEnrollment->student_id);
            for ($month = 0; $month < 36; $month++) {
                $dueDate = $periodStart->copy()->addMonths($month)->day(5);
                $future = $dueDate->isFuture();
                $this->transaction($firstEnrollment, $firstStudent, $unit, $dueDate, 'Despesa operacional - unidade 3', 180 + (($month % 6) * 15), $future ? 'pending' : 'paid', 'expense');
            }
        });
    }

    private function teacher(Unit $unit): User
    {
        $user = User::firstOrCreate(
            ['email' => 'instrutor.teste.unidade3@upsoluctions.com.br'],
            ['name' => 'Instrutor de Teste Unidade 3', 'password' => Hash::make('P@ssw0rd'), 'unit_id' => $unit->id, 'role' => UserRole::TEACHER, 'active' => true, 'email_verified_at' => now()],
        );
        TeacherProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['cpf' => '33333333333', 'phone' => '83988880000', 'active' => true],
        );

        return $user;
    }

    /** @return list<StudentProfile> */
    private function students(Unit $unit): array
    {
        $students = [];
        for ($index = 1; $index <= 5; $index++) {
            $user = User::firstOrCreate(
                ['email' => 'aluno.teste.unidade3.'.$index.'@upsoluctions.com.br'],
                ['name' => 'Aluno Teste Unidade 3 '.$index, 'password' => Hash::make('P@ssw0rd'), 'unit_id' => $unit->id, 'role' => UserRole::STUDENT, 'active' => true, 'email_verified_at' => now()],
            );
            $students[] = StudentProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['cpf' => '444444444'.str_pad((string) $index, 2, '0', STR_PAD_LEFT), 'birth_date' => today()->subYears(25 + $index), 'phone' => '839999900'.str_pad((string) $index, 2, '0', STR_PAD_LEFT), 'number' => (string) (100 + $index)],
            );
        }

        return $students;
    }

    private function plans(): Collection
    {
        return collect([
            ['name' => 'Plano Teste Unidade 3 Mensal', 'description' => 'Plano para movimentação de teste.', 'duration_months' => 1, 'installments' => 1, 'price' => 89.90, 'active' => true],
            ['name' => 'Plano Teste Unidade 3 Trimestral', 'description' => 'Plano para movimentação de teste.', 'duration_months' => 3, 'installments' => 3, 'price' => 239.90, 'active' => true],
        ])->map(fn (array $data): Plan => Plan::updateOrCreate(['name' => $data['name']], $data));
    }

    private function transaction(Enrollment $enrollment, StudentProfile $student, Unit $unit, Carbon $dueDate, string $description, float $amount, string $status, string $type = 'income'): void
    {
        FinancialTransaction::firstOrCreate(
            ['enrollment_id' => $enrollment->id, 'student_id' => $student->id, 'unit_id' => $unit->id, 'due_date' => $dueDate->toDateString(), 'description' => $description],
            ['amount' => $amount, 'paid_at' => $status === 'paid' ? $dueDate->copy()->addDay()->setTime(12, 0) : null, 'status' => $status, 'payment_method' => $status === 'paid' ? 'pix' : null, 'transaction_type' => $type, 'notes' => 'Registro criado pelo UnitThreeMovementSeeder.'],
        );
    }
}
