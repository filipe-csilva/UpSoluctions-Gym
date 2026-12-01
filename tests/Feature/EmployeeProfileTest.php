<?php

use App\Enums\UserRole;
use App\Models\Unit;
use App\Models\User;
use App\Services\JwtTokenService;

it('persists the employee profile fields submitted during registration', function () {
    config(['jwt.secret' => str_repeat('test-secret-', 8), 'jwt.ttl' => 60]);
    $unit = Unit::create(['name' => 'Unidade Perfil', 'code' => 'PERFIL', 'active' => true]);
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'unit_id' => $unit->id]);
    $token = app(JwtTokenService::class)->issue($admin);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/employees', [
        'name' => 'Funcionário Perfil',
        'email' => 'funcionario.perfil@example.com',
        'role' => 'financial',
        'unit_id' => $unit->id,
        'cpf' => '12345678909',
        'birth_date' => '1990-01-15',
        'phone' => '83999999999',
        'gender' => 'F',
        'address' => 'Rua Teste',
        'number' => '123',
        'neighborhood' => 'Centro',
        'city' => 'Bayeux',
        'state' => 'PB',
        'zip_code' => '58300000',
        'notes' => 'Observação de teste',
    ]);

    $response->assertCreated();
    $profile = User::where('email', 'funcionario.perfil@example.com')->firstOrFail()->employeeProfile;

    expect($profile)->not->toBeNull()
        ->and($profile->phone)->toBe('83999999999')
        ->and($profile->birth_date?->toDateString())->toBe('1990-01-15')
        ->and($profile->gender)->toBe('F')
        ->and($profile->address)->toBe('Rua Teste')
        ->and($profile->number)->toBe('123')
        ->and($profile->neighborhood)->toBe('Centro')
        ->and($profile->city)->toBe('Bayeux')
        ->and($profile->state)->toBe('PB')
        ->and($profile->zip_code)->toBe('58300000')
        ->and($profile->notes)->toBe('Observação de teste');
});
