<?php

use App\Enums\UserRole;
use App\Models\GeneralSetting;
use App\Models\Unit;
use App\Models\User;

it('restricts settings to administrators while allowing managers to manage users', function () {
    $manager = User::factory()->create(['role' => UserRole::MANAGER]);
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);

    $this->actingAs($manager)->get(route('settings.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('users.index'))->assertOk();
    $this->actingAs($admin)->get(route('settings.index'))->assertOk();
});

it('allows managers to edit non-administrators but not administrators', function () {
    $manager = User::factory()->create(['role' => UserRole::MANAGER]);
    $student = User::factory()->create(['role' => UserRole::STUDENT]);
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);

    $this->actingAs($manager)->get(route('users.edit', $student))->assertOk();
    $this->actingAs($manager)->put(route('users.update', $student), [
        'name' => 'Aluno atualizado',
        'email' => $student->email,
        'role' => 'student',
        'unit_id' => '',
        'active' => '1',
    ])->assertRedirect(route('users.show', $student, absolute: false));

    $this->actingAs($manager)->get(route('users.edit', $admin))->assertForbidden();
    $this->actingAs($manager)->put(route('users.update', $admin), [
        'name' => 'Administrador bloqueado',
        'email' => $admin->email,
        'role' => 'admin',
        'unit_id' => '',
        'active' => '1',
    ])->assertForbidden();
});

it('prevents managers from accessing unit registration', function () {
    $manager = User::factory()->create(['role' => UserRole::MANAGER]);

    $this->actingAs($manager)->get(route('units.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('units.create'))->assertForbidden();
});

it('allows an administrator to create and update users', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);
    $unit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);

    $response = $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Usuário de teste',
        'email' => 'usuario.teste@example.com',
        'role' => 'teacher',
        'unit_id' => $unit->id,
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'active' => '1',
    ]);

    $user = User::where('email', 'usuario.teste@example.com')->firstOrFail();
    $response->assertRedirect(route('users.index', absolute: false));
    expect($user->role)->toBe(UserRole::TEACHER);

    $this->actingAs($admin)->put(route('settings.update'), [
        'company_name' => 'GymControl Centro',
        'company_document' => '',
        'company_phone' => '',
        'company_email' => '',
        'company_address' => '',
        'timezone' => 'America/Fortaleza',
    ])->assertRedirect();

    expect(GeneralSetting::valueFor('company_name'))->toBe('GymControl Centro');
});
test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
