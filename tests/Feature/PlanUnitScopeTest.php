<?php

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;
use App\Services\JwtTokenService;

beforeEach(function (): void {
    $this->ownUnit = Unit::factory()->create();
    $this->otherUnit = Unit::factory()->create();
    $this->manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $this->ownUnit->id]);
    $this->sharedPlan = Plan::factory()->create(['name' => 'Plano Geral']);
    $this->ownPlan = Plan::factory()->for($this->ownUnit)->create(['name' => 'Plano Centro']);
    $this->otherPlan = Plan::factory()->for($this->otherUnit)->create(['name' => 'Plano Norte']);
});

function planHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.app(JwtTokenService::class)->issue($user)];
}

function planPayload(array $overrides = []): array
{
    return ['name' => 'Plano Novo', 'duration_months' => 1, 'installments' => 1, 'price' => 99.9, 'active' => true, ...$overrides];
}

function enrollmentPayload(StudentProfile $student, Plan $plan, Unit $unit): array
{
    return ['student_id' => $student->id, 'plan_id' => $plan->id, 'unit_id' => $unit->id, 'start_date' => today()->toDateString(), 'end_date' => today()->addMonth()->toDateString(), 'price' => 99.9, 'status' => 'active', 'payment_day' => 10];
}

it('applies the plan permissions per unit', function (string $plan, string $ability, bool $allowed) {
    expect($this->manager->can($ability, $this->{$plan}))->toBe($allowed);
})->with([
    'shared plan is visible' => ['sharedPlan', 'view', true],
    'shared plan is read only' => ['sharedPlan', 'update', false],
    'own unit plan is editable' => ['ownPlan', 'update', true],
    'own unit plan is deletable' => ['ownPlan', 'delete', true],
    'other unit plan is hidden' => ['otherPlan', 'view', false],
    'other unit plan is not editable' => ['otherPlan', 'update', false],
]);

it('lets the administrator change every plan', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);

    expect($admin->can('update', $this->sharedPlan))->toBeTrue()
        ->and($admin->can('update', $this->otherPlan))->toBeTrue();
});

it('lists for a manager only the shared plans and the plans of the controlled units', function () {
    $this->getJson('/api/v1/plans', planHeaders($this->manager))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Plano Centro')
        ->assertJsonPath('data.1.name', 'Plano Geral');
});

it('hides a plan of another unit from a manager', function () {
    $this->getJson('/api/v1/plans/'.$this->otherPlan->id, planHeaders($this->manager))->assertNotFound();
});

it('requires a manager to link a new plan to a controlled unit', function () {
    $this->postJson('/api/v1/plans', planPayload(), planHeaders($this->manager))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unit_id' => 'Selecione a unidade do plano.']);

    $this->postJson('/api/v1/plans', planPayload(['unit_id' => $this->otherUnit->id]), planHeaders($this->manager))->assertForbidden();

    $this->postJson('/api/v1/plans', planPayload(['unit_id' => $this->ownUnit->id]), planHeaders($this->manager))
        ->assertCreated()
        ->assertJsonPath('data.unit_id', $this->ownUnit->id);

    expect(Plan::where('name', 'Plano Novo')->value('unit_id'))->toBe($this->ownUnit->id);
});

it('prevents a manager from changing a plan shared by every unit', function () {
    $this->putJson('/api/v1/plans/'.$this->sharedPlan->id, planPayload(['name' => 'Alterado', 'unit_id' => $this->ownUnit->id]), planHeaders($this->manager))
        ->assertForbidden();

    expect($this->sharedPlan->fresh())->name->toBe('Plano Geral')->unit_id->toBeNull();
});

it('allows the same plan name in different units', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);

    $this->postJson('/api/v1/plans', planPayload(['name' => 'Plano Centro', 'unit_id' => $this->otherUnit->id]), planHeaders($admin))->assertCreated();
    $this->postJson('/api/v1/plans', planPayload(['name' => 'Plano Centro', 'unit_id' => $this->ownUnit->id]), planHeaders($admin))
        ->assertJsonValidationErrors('name');
});

it('offers in the enrollment form only the plans available to the manager', function () {
    $response = $this->getJson('/api/v1/enrollments/options', planHeaders($this->manager))->assertOk();

    expect(collect($response->json('data.plans'))->pluck('name')->sort()->values()->all())->toBe(['Plano Centro', 'Plano Geral']);
});

it('rejects an enrollment with a plan of another unit', function () {
    $student = StudentProfile::factory()->for(User::factory()->state(['role' => UserRole::STUDENT, 'unit_id' => $this->ownUnit->id]))->create();

    $this->postJson('/api/v1/enrollments', enrollmentPayload($student, $this->otherPlan, $this->ownUnit), planHeaders($this->manager))
        ->assertJsonValidationErrors(['plan_id' => 'O plano selecionado não é oferecido pela unidade da matrícula.']);

    expect(Enrollment::count())->toBe(0);
});

it('prevents a manager from enrolling a student of another unit', function () {
    $student = StudentProfile::factory()->for(User::factory()->state(['role' => UserRole::STUDENT, 'unit_id' => $this->otherUnit->id]))->create();

    $this->postJson('/api/v1/enrollments', enrollmentPayload($student, $this->sharedPlan, $this->ownUnit), planHeaders($this->manager))
        ->assertForbidden();

    expect(Enrollment::count())->toBe(0);
});

it('enrolls a student of the unit with a plan of the unit', function () {
    $student = StudentProfile::factory()->for(User::factory()->state(['role' => UserRole::STUDENT, 'unit_id' => $this->ownUnit->id]))->create();

    $this->postJson('/api/v1/enrollments', enrollmentPayload($student, $this->ownPlan, $this->ownUnit), planHeaders($this->manager))
        ->assertCreated();

    expect(Enrollment::where('student_id', $student->id)->value('plan_id'))->toBe($this->ownPlan->id);
});

it('shows the plan editing actions only when the manager can change the plan', function () {
    $this->actingAs($this->manager)
        ->get(route('plans.show', $this->sharedPlan->id))
        ->assertOk()
        ->assertSee('Todas as unidades')
        ->assertDontSee(route('plans.edit', ['plan' => $this->sharedPlan->id]));

    $this->actingAs($this->manager)
        ->get(route('plans.show', $this->ownPlan->id))
        ->assertOk()
        ->assertSee(route('plans.edit', ['plan' => $this->ownPlan->id]));
});
