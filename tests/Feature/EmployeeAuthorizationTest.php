<?php

use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\Unit;
use App\Models\User;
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

    $response->assertForbidden();
    expect($admin->fresh()->role)->toBe(UserRole::ADMIN);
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
    ]);

    $response->assertCreated()->assertJsonPath('reset_link_sent', true);
    Notification::assertSentTo(User::where('email', 'funcionario.teste@example.com')->firstOrFail(), PasswordSetupNotification::class);
});
