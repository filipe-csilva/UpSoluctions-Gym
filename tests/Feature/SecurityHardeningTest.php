<?php

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\FinancialTransaction;
use App\Models\PhysicalAssessment;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;
use App\Services\JwtTokenService;
use App\Services\StudentAccessService;

beforeEach(function (): void {
    $this->ownUnit = Unit::factory()->create();
    $this->otherUnit = Unit::factory()->create();
    $this->otherStudent = StudentProfile::factory()->for(User::factory()->state(['role' => UserRole::STUDENT, 'unit_id' => $this->otherUnit->id]))->create();
});

function hardeningHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.app(JwtTokenService::class)->issue($user)];
}

function assessmentPayload(StudentProfile $student, User $teacher): array
{
    return ['student_id' => $student->id, 'teacher_id' => $teacher->id, 'assessment_date' => today()->toDateString(), 'height' => 1.75, 'weight' => 80];
}

it('refuses assessments and workout plans to the financial role', function () {
    $financial = User::factory()->create(['role' => UserRole::FINANCIAL, 'unit_id' => $this->ownUnit->id]);

    $this->getJson('/api/v1/assessments', hardeningHeaders($financial))->assertForbidden();
    $this->getJson('/api/v1/students/'.$this->otherStudent->id.'/assessments', hardeningHeaders($financial))->assertForbidden();
    $this->getJson('/api/v1/workout-plans', hardeningHeaders($financial))->assertForbidden();
    $this->getJson('/api/v1/workout-plans/options', hardeningHeaders($financial))->assertForbidden();
});

it('prevents a manager from reading the assessments of another unit', function () {
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $this->ownUnit->id]);
    $teacher = User::factory()->create(['role' => UserRole::TEACHER, 'unit_id' => $this->otherUnit->id]);
    PhysicalAssessment::create(assessmentPayload($this->otherStudent, $teacher));

    $this->getJson('/api/v1/students/'.$this->otherStudent->id.'/assessments', hardeningHeaders($manager))->assertForbidden();
    $this->getJson('/api/v1/assessments', hardeningHeaders($manager))->assertOk()->assertJsonCount(0, 'data');
});

it('prevents a teacher from assessing a student of another unit', function () {
    $teacher = User::factory()->create(['role' => UserRole::TEACHER, 'unit_id' => $this->ownUnit->id]);

    $this->postJson('/api/v1/assessments', assessmentPayload($this->otherStudent, $teacher), hardeningHeaders($teacher))->assertForbidden();

    expect(PhysicalAssessment::count())->toBe(0);
});

it('records the authenticated teacher as the assessor', function () {
    $teacher = User::factory()->create(['role' => UserRole::TEACHER, 'unit_id' => $this->otherUnit->id]);
    $anotherTeacher = User::factory()->create(['role' => UserRole::TEACHER, 'unit_id' => $this->otherUnit->id]);

    $this->postJson('/api/v1/assessments', assessmentPayload($this->otherStudent, $anotherTeacher), hardeningHeaders($teacher))->assertCreated();

    expect(PhysicalAssessment::sole()->teacher_id)->toBe($teacher->id);
});

it('rejects an assessor that is not an active teacher', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);

    $this->postJson('/api/v1/assessments', assessmentPayload($this->otherStudent, $this->otherStudent->user), hardeningHeaders($admin))
        ->assertJsonValidationErrors(['teacher_id' => 'Selecione um instrutor ativo.']);
});

it('limits authenticated API requests per user', function () {
    $student = User::factory()->create(['role' => UserRole::STUDENT]);
    $headers = hardeningHeaders($student);

    for ($attempt = 0; $attempt < 120; $attempt++) {
        $this->getJson('/api/v1/auth/me', $headers)->assertOk();
    }

    $this->getJson('/api/v1/auth/me', $headers)->assertTooManyRequests();
});

it('syncs only the requested students', function () {
    $enrolledStudent = StudentProfile::factory()->for(User::factory()->state(['role' => UserRole::STUDENT, 'unit_id' => $this->ownUnit->id, 'active' => false]))->create();
    Enrollment::factory()->for($enrolledStudent, 'student')->create(['start_date' => today()->subDay(), 'end_date' => today()->addMonth()]);
    $this->otherStudent->user->update(['active' => true]);

    expect(app(StudentAccessService::class)->syncStudentStatuses([$enrolledStudent->id]))->toBe(1)
        ->and($enrolledStudent->user->fresh()->active)->toBeTrue()
        ->and($this->otherStudent->user->fresh()->active)->toBeTrue();
});

it('groups the paid transactions of the dashboard by month', function () {
    $this->travelTo(now()->setDate(2026, 12, 15));
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);
    FinancialTransaction::factory()->paid()->create(['amount' => 100, 'paid_at' => now()]);
    FinancialTransaction::factory()->paid()->create(['amount' => 40, 'paid_at' => now()->subMonthNoOverflow()]);
    FinancialTransaction::factory()->paid()->create(['amount' => 25, 'paid_at' => now(), 'transaction_type' => 'expense', 'cost_classification' => 'fixed']);

    $response = $this->getJson('/api/v1/dashboard/summary?financial_period=3m', hardeningHeaders($admin))->assertOk();

    expect($response->json('data.financial_evolution'))->toHaveCount(3)
        ->and($response->json('data.financial_evolution.1.revenue'))->toEqual(40)
        ->and($response->json('data.financial_evolution.2.revenue'))->toEqual(100)
        ->and($response->json('data.financial_evolution.2.expenses'))->toEqual(25)
        ->and($response->json('data.financial_period_revenue'))->toEqual(140)
        ->and($response->json('data.financial_period_fixed_expenses'))->toEqual(25);
});
