<?php

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\Exercise;
use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\Unit;
use App\Models\User;
use App\Services\JwtTokenService;
use App\Services\PasswordSetupService;
use Illuminate\Support\Facades\Notification;

function apiAs(User $user): array
{
    return ['Authorization' => 'Bearer '.app(JwtTokenService::class)->issue($user)];
}

it('refuses the employee list to roles outside administration', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->getJson('/api/v1/employees', apiAs($user))->assertForbidden();
})->with([UserRole::STUDENT, UserRole::TEACHER, UserRole::FINANCIAL]);

it('refuses exercise changes to students', function () {
    $student = User::factory()->create(['role' => UserRole::STUDENT]);
    $exercise = Exercise::create(['name' => 'Supino', 'muscle_group' => 'Peito', 'active' => true]);

    $this->postJson('/api/v1/exercises', ['name' => 'Agachamento'], apiAs($student))->assertForbidden();
    $this->postJson('/api/v1/exercises/'.$exercise->id, ['name' => 'Alterado'], apiAs($student))->assertForbidden();
    $this->deleteJson('/api/v1/exercises/'.$exercise->id, [], apiAs($student))->assertForbidden();

    expect($exercise->fresh())->name->toBe('Supino')->active->toBeTrue();
});

it('refuses the enrollment list to teachers', function () {
    $teacher = User::factory()->create(['role' => UserRole::TEACHER]);
    Enrollment::factory()->create();

    $this->getJson('/api/v1/enrollments', apiAs($teacher))->assertForbidden();
});

it('prevents a student from reading the enrollment history of a classmate', function () {
    $unit = Unit::factory()->create();
    $classmate = StudentProfile::factory()->for(User::factory()->state(['role' => UserRole::STUDENT, 'unit_id' => $unit->id]))->create();
    $student = User::factory()->create(['role' => UserRole::STUDENT, 'unit_id' => $unit->id]);
    Enrollment::factory()->for($classmate, 'student')->for($unit)->create();

    $this->getJson('/api/v1/students/'.$classmate->id.'/enrollments', apiAs($student))->assertForbidden();
});

it('limits student profile access to admins, managers of the unit and the student', function (string $viewer, bool $allowed) {
    $unit = Unit::factory()->create();
    $student = StudentProfile::factory()->for(User::factory()->state(['role' => UserRole::STUDENT, 'unit_id' => $unit->id]))->create();
    $user = match ($viewer) {
        'self' => $student->user,
        'manager of unit' => User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $unit->id]),
        'manager of other unit' => User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => Unit::factory()->create()->id]),
        'teacher of unit' => User::factory()->create(['role' => UserRole::TEACHER, 'unit_id' => $unit->id]),
        'classmate' => User::factory()->create(['role' => UserRole::STUDENT, 'unit_id' => $unit->id]),
        'admin' => User::factory()->create(['role' => UserRole::ADMIN]),
    };

    expect($user->can('view', $student))->toBe($allowed);
})->with([
    ['admin', true],
    ['self', true],
    ['manager of unit', true],
    ['manager of other unit', false],
    ['teacher of unit', false],
    ['classmate', false],
]);

it('returns pagination metadata for the teacher list', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);
    TeacherProfile::factory()->count(31)->create();

    $this->getJson('/api/v1/teachers', apiAs($admin))
        ->assertOk()
        ->assertJsonPath('meta.total', 31)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonCount(30, 'data');
});

it('reports a failed password setup without aborting the registration', function () {
    Notification::shouldReceive('send')->andThrow(new RuntimeException('SMTP indisponível'));

    expect(app(PasswordSetupService::class)->send(User::factory()->create()))->toBeFalse();
});

it('hides the delete button of an instructor from managers', function () {
    $unit = Unit::factory()->create();
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $unit->id]);
    $teacher = TeacherProfile::factory()->for(User::factory()->state(['role' => UserRole::TEACHER, 'unit_id' => $unit->id]))->create();

    $this->actingAs($manager)
        ->get(route('teachers.show', $teacher->id))
        ->assertOk()
        ->assertDontSee('Excluir instrutor');
});
