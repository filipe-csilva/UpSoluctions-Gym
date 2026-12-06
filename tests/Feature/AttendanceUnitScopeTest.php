<?php

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;
use App\Services\JwtTokenService;

beforeEach(function (): void {
    $this->ownUnit = Unit::factory()->create(['name' => 'Unidade Centro']);
    $this->otherUnit = Unit::factory()->create(['name' => 'Unidade Norte']);
    $this->ownStudent = StudentProfile::factory()->for(User::factory()->state(['name' => 'Aluno Centro', 'role' => UserRole::STUDENT, 'unit_id' => $this->ownUnit->id]))->create();
    $this->otherStudent = StudentProfile::factory()->for(User::factory()->state(['name' => 'Aluno Norte', 'role' => UserRole::STUDENT, 'unit_id' => $this->otherUnit->id]))->create();
    $this->manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $this->ownUnit->id]);
});

function attendanceHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.app(JwtTokenService::class)->issue($user)];
}

function attendanceAt(StudentProfile $student, Unit $unit): Attendance
{
    return Attendance::create(['student_id' => $student->id, 'unit_id' => $unit->id, 'registered_by' => $student->user_id, 'date' => today(), 'entry_time' => '08:00', 'type' => 'regular']);
}

it('lists only the attendances of the units a manager controls', function () {
    $ownAttendance = attendanceAt($this->ownStudent, $this->ownUnit);
    attendanceAt($this->otherStudent, $this->otherUnit);

    $this->getJson('/api/v1/attendances', attendanceHeaders($this->manager))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $ownAttendance->id);
});

it('offers a manager only the students and units of the controlled units', function () {
    $this->getJson('/api/v1/attendances/options', attendanceHeaders($this->manager))
        ->assertOk()
        ->assertJsonPath('data.students', [['id' => $this->ownStudent->id, 'name' => 'Aluno Centro']])
        ->assertJsonPath('data.units', [['id' => $this->ownUnit->id, 'name' => 'Unidade Centro']]);
});

it('prevents a manager from registering attendance in another unit', function () {
    $this->postJson('/api/v1/attendances', [
        'student_id' => $this->otherStudent->id,
        'unit_id' => $this->otherUnit->id,
        'date' => today()->toDateString(),
        'entry_time' => '08:00',
        'type' => 'regular',
    ], attendanceHeaders($this->manager))->assertForbidden();

    expect(Attendance::count())->toBe(0);
});

it('lets a student choose any active unit without exposing other students', function () {
    $this->getJson('/api/v1/attendances/options', attendanceHeaders($this->ownStudent->user))
        ->assertOk()
        ->assertJsonPath('data.students', [])
        ->assertJsonCount(2, 'data.units');
});

it('refuses the attendance list to the financial role', function () {
    $financial = User::factory()->create(['role' => UserRole::FINANCIAL, 'unit_id' => $this->ownUnit->id]);

    $this->getJson('/api/v1/attendances', attendanceHeaders($financial))->assertForbidden();
});
