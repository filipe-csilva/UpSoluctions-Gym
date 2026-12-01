<?php

use App\Enums\UserRole;
use App\Models\GeneralSetting;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;
use App\Services\JwtTokenService;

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

it('allows managers to access unit and instructor registration', function () {
    $manager = User::factory()->create(['role' => UserRole::MANAGER]);

    $this->actingAs($manager)->get(route('units.index'))->assertOk();
    $this->actingAs($manager)->get(route('units.create'))->assertOk();
    $this->actingAs($manager)->get(route('teachers.create'))->assertOk();
});

it('allows a manager to create a unit and links it to the manager', function () {
    config(['jwt.secret' => str_repeat('test-secret-', 8), 'jwt.ttl' => 60]);
    $managerUnit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $managerUnit->id]);
    $token = app(JwtTokenService::class)->issue($manager);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/units', [
        'name' => 'Unidade Norte',
        'code' => 'NORTE',
        'active' => true,
    ]);

    $response->assertCreated();
    $unit = Unit::where('code', 'NORTE')->firstOrFail();
    expect($manager->managedUnits()->whereKey($unit)->exists())->toBeTrue();
});

it('does not expose students from another unit to a manager', function () {
    config(['jwt.secret' => str_repeat('test-secret-', 8), 'jwt.ttl' => 60]);
    $managerUnit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $otherUnit = Unit::create(['name' => 'Unidade Norte', 'code' => 'NORTE', 'active' => true]);
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $managerUnit->id]);
    $visibleStudent = User::factory()->create(['role' => UserRole::STUDENT, 'unit_id' => $managerUnit->id, 'name' => 'Aluno Centro']);
    $hiddenStudent = User::factory()->create(['role' => UserRole::STUDENT, 'unit_id' => $otherUnit->id, 'name' => 'Aluno Norte']);
    StudentProfile::create(['user_id' => $visibleStudent->id, 'cpf' => '52998224725', 'birth_date' => '1990-01-01', 'phone' => '11999999999', 'number' => '10']);
    StudentProfile::create(['user_id' => $hiddenStudent->id, 'cpf' => '12345678909', 'birth_date' => '1991-01-01', 'phone' => '11999999998', 'number' => '20']);
    $token = app(JwtTokenService::class)->issue($manager);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/students')
        ->assertOk()
        ->assertJsonFragment(['name' => 'Aluno Centro'])
        ->assertJsonMissing(['name' => 'Aluno Norte']);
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
