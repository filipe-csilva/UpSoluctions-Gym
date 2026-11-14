<?php

use App\Enums\UserRole;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;

it('allows a teacher to open their students page without a teacher profile record', function () {
    $unit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $teacher = User::factory()->create(['role' => UserRole::TEACHER, 'unit_id' => $unit->id]);

    $response = $this->actingAs($teacher)->get(route('teachers.my-students'));

    $response->assertOk()->assertViewIs('teachers.my-students');
});

it('opens the teacher dashboard instead of the news-only panel', function () {
    $unit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $teacher = User::factory()->create(['role' => UserRole::TEACHER, 'unit_id' => $unit->id]);

    $response = $this->actingAs($teacher)->get(route('dashboard'));

    $response->assertOk()->assertViewIs('teacher-dashboard');
});

it('opens the student dashboard with the standard dashboard layout', function () {
    $unit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $student = User::factory()->create(['role' => UserRole::STUDENT, 'unit_id' => $unit->id]);
    StudentProfile::create(['user_id' => $student->id, 'cpf' => '52998224725', 'birth_date' => '1990-01-01', 'phone' => '11999999999', 'number' => '10']);

    $response = $this->actingAs($student)->get(route('dashboard'));

    $response->assertOk()->assertViewIs('student-dashboard');
});

it('opens the management dashboard without passing fluent values to the view', function () {
    $unit = Unit::create(['name' => 'Unidade Centro', 'code' => 'CENTRO', 'active' => true]);
    $manager = User::factory()->create(['role' => UserRole::MANAGER, 'unit_id' => $unit->id]);

    $response = $this->actingAs($manager)->get(route('dashboard'));

    $response->assertOk()
        ->assertViewIs('dashboard')
        ->assertSee('Saúde Financeira')
        ->assertSee('/build/assets/')
        ->assertSee('adminlte-', false);
});

it('renders the home page with the AdminLTE asset bundle', function () {
    $manager = User::factory()->create(['role' => UserRole::MANAGER]);

    $this->actingAs($manager)->get(route('home'))
        ->assertOk()
        ->assertViewIs('panel')
        ->assertSee('/build/assets/')
        ->assertSee('adminlte-', false)
        ->assertSee('rel="stylesheet" href="http://localhost/build/assets/adminlte-', false)
        ->assertSee('type="module" src="http://localhost/build/assets/adminlte-', false);
});
