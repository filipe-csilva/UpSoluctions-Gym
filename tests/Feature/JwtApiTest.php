<?php

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Unit;
use App\Models\User;

beforeEach(function (): void {
    config([
        'jwt.secret' => str_repeat('test-secret-', 8),
        'jwt.ttl' => 60,
    ]);
});

it('rejects API requests without a JWT', function () {
    $response = $this->getJson('/api/v1/students');

    $response->assertUnauthorized();
});

it('publishes the current OpenAPI specification without browser caching', function () {
    $specification = $this->get('/api/openapi.yaml');

    $specification->assertOk()
        ->assertHeader('Content-Type', 'application/yaml; charset=UTF-8')
        ->assertSee('/students/{student}', false)
        ->assertSee('/employees', false);

    expect($specification->headers->get('Cache-Control'))->toContain('no-store');

    $this->get('/api/docs')
        ->assertOk()
        ->assertSee('swagger-ui-bundle.js', false)
        ->assertSee('openapi.yaml?v=', false)
        ->assertSee("docExpansion: 'list'", false)
        ->assertSee('persistAuthorization: true', false)
        ->assertSee('validatorUrl: null', false);
});

it('authenticates with JWT and accesses a protected endpoint', function () {
    $user = User::factory()->create([
        'role' => UserRole::ADMIN,
        'email' => 'api@example.com',
        'password' => 'password',
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => 'api@example.com',
        'password' => 'password',
    ]);

    $login->assertOk()->assertJsonStructure(['token', 'token_type', 'expires_in', 'user' => ['id', 'email', 'role']]);
    $token = $login->json('token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/students')
        ->assertOk()
        ->assertJsonStructure(['data', 'links', 'meta']);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/dashboard/summary')
        ->assertOk()
        ->assertJsonStructure(['data' => ['students' => ['active', 'inactive'], 'teachers_active', 'enrollments_active', 'monthly_revenue']]);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/announcements')
        ->assertOk()
        ->assertJsonStructure(['data', 'links', 'meta']);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/messages')
        ->assertOk()
        ->assertJsonStructure(['data', 'links', 'meta']);
});

it('manages plans exclusively through the authenticated API', function () {
    $user = User::factory()->create([
        'role' => UserRole::ADMIN,
        'email' => 'plans-api@example.com',
        'password' => 'password',
    ]);
    $token = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('token');
    $headers = ['Authorization' => 'Bearer '.$token];

    $created = $this->withHeaders($headers)->postJson('/api/v1/plans', [
        'name' => 'Plano API',
        'description' => 'Criado pelo endpoint.',
        'duration_months' => 1,
        'installments' => 1,
        'price' => 99.90,
        'active' => true,
    ]);

    $created->assertCreated()->assertJsonPath('data.name', 'Plano API');
    $planId = $created->json('data.id');

    $this->withHeaders($headers)->putJson('/api/v1/plans/'.$planId, [
        'name' => 'Plano API atualizado',
        'description' => 'Atualizado pelo endpoint.',
        'duration_months' => 1,
        'installments' => 1,
        'price' => 109.90,
        'active' => true,
    ])->assertOk()->assertJsonPath('data.name', 'Plano API atualizado');

    $this->withHeaders($headers)->deleteJson('/api/v1/plans/'.$planId)->assertOk();

    expect(Plan::query()->whereKey($planId)->exists())->toBeFalse();
});

it('revokes a JWT when the user logs out', function () {
    $user = User::factory()->create(['role' => UserRole::ADMIN, 'email' => 'logout@example.com', 'password' => 'password']);
    $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])->json('token');
    $headers = ['Authorization' => 'Bearer '.$token];

    $this->withHeaders($headers)->postJson('/api/v1/auth/logout')->assertOk();
    $this->withHeaders($headers)->getJson('/api/v1/auth/me')->assertUnauthorized();
});

it('blocks students from administrative reports', function () {
    $user = User::factory()->create(['role' => UserRole::STUDENT, 'email' => 'student-report@example.com', 'password' => 'password']);
    $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])->json('token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/reports')
        ->assertForbidden();
});

it('prevents a student from viewing another unit', function () {
    $home = Unit::create(['name' => 'Unidade do aluno', 'code' => 'HOME', 'active' => true]);
    $other = Unit::create(['name' => 'Outra unidade', 'code' => 'OTHER', 'active' => true]);
    $user = User::factory()->create(['role' => UserRole::STUDENT, 'unit_id' => $home->id, 'email' => 'student-unit@example.com', 'password' => 'password']);
    $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])->json('token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/units/'.$other->id)
        ->assertForbidden();
});
