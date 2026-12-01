<?php

use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use App\Notifications\PasswordSetupNotification;
use App\Services\JwtTokenService;
use Illuminate\Support\Facades\Notification;

it('prevents a manager from editing an admin employee', function () {
    $unit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $unit->id]);
    $manager->managedUnits()->attach($unit);
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'unit_id' => $unit->id]);
    $employee = EmployeeProfile::create(['user_id' => $admin->id]);

    $response = $this->actingAs($manager)->get(route('employees.edit', $employee));

    $response->assertRedirect(route('employees.index', absolute: false));
    expect($admin->fresh()->role)->toBe(UserRole::ADMIN);
});

it('limits a manager to employees from controlled units', function () {
    $managerUnit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $otherUnit = Unit::create(['name' => 'Unidade Norte', 'code' => 'NORTE', 'active' => true]);
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $managerUnit->id]);
    $manager->managedUnits()->attach($managerUnit);
    $sameUnitEmployee = User::factory()->create(['role' => UserRole::FINANCIAL, 'unit_id' => $managerUnit->id, 'name' => 'Financeiro Centro']);
    $otherUnitEmployee = User::factory()->create(['role' => UserRole::FINANCIAL, 'unit_id' => $otherUnit->id, 'name' => 'Financeiro Norte']);
    EmployeeProfile::create(['user_id' => $sameUnitEmployee->id]);
    EmployeeProfile::create(['user_id' => $otherUnitEmployee->id]);
    config(['jwt.secret' => str_repeat('test-secret-', 8), 'jwt.ttl' => 60]);
    $token = app(JwtTokenService::class)->issue($manager);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/employees');

    $response->assertOk()->assertJsonFragment(['name' => 'Financeiro Centro'])->assertJsonMissing(['name' => 'Financeiro Norte']);
});

it('allows a manager to edit a non-admin employee in a controlled unit', function () {
    config(['jwt.secret' => str_repeat('test-secret-', 8), 'jwt.ttl' => 60]);
    $unit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $unit->id]);
    $manager->managedUnits()->attach($unit);
    $employeeUser = User::factory()->create(['role' => UserRole::FINANCIAL, 'unit_id' => $unit->id]);
    $employee = EmployeeProfile::create(['user_id' => $employeeUser->id]);
    $token = app(JwtTokenService::class)->issue($manager);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)->putJson('/api/v1/employees/'.$employee->id, [
        'name' => 'Funcionário atualizado',
        'email' => $employeeUser->email,
        'role' => 'financial',
        'unit_id' => $unit->id,
        'cpf' => '12345678909',
        'birth_date' => '1990-01-15',
        'phone' => '83999999999',
        'active' => true,
    ]);

    $response->assertOk();
    expect($employeeUser->fresh()->name)->toBe('Funcionário atualizado');
});

it('sends a password setup notification when an employee is created', function () {
    Notification::fake();
    config(['jwt.secret' => str_repeat('test-secret-', 8), 'jwt.ttl' => 60]);

    $unit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'unit_id' => $unit->id]);
    $token = app(JwtTokenService::class)->issue($admin);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/employees', [
        'name' => 'Funcionário Teste',
        'email' => 'funcionario.teste@example.com',
        'role' => 'financial',
        'unit_id' => $unit->id,
        'cpf' => '12345678909',
        'birth_date' => '1990-01-15',
        'phone' => '83999999999',
    ]);

    $response->assertCreated()->assertJsonPath('reset_link_sent', true);
    Notification::assertSentTo(User::where('email', 'funcionario.teste@example.com')->firstOrFail(), PasswordSetupNotification::class);
});

it('allows a manager to register an instructor in a controlled unit', function () {
    Notification::fake();
    config(['jwt.secret' => str_repeat('test-secret-', 8), 'jwt.ttl' => 60]);

    $unit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $unit->id]);
    $token = app(JwtTokenService::class)->issue($manager);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/teachers', [
        'name' => 'Instrutor Centro',
        'email' => 'instrutor.centro@example.com',
        'unit_id' => $unit->id,
        'cpf' => '11144477735',
        'birth_date' => '1990-01-15',
        'phone' => '83999999999',
    ]);

    $response->assertCreated();
    expect(User::where('email', 'instrutor.centro@example.com')->value('role'))->toBe(UserRole::TEACHER);
    Notification::assertSentTo(User::where('email', 'instrutor.centro@example.com')->firstOrFail(), PasswordResetNotification::class);
});
