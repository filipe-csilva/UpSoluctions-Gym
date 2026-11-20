<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\Api\V1\StudentResource;
use App\Models\ActivityLog;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\PasswordSetupNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $students = StudentProfile::query()
            ->with('user:id,name,email,unit_id')
            ->when($user->role === UserRole::STUDENT, function ($query) use ($user): void {
                $query->whereKey($user->studentProfile?->id)
                    ->whereHas('user', fn ($userQuery) => $userQuery->where('active', true));
            })
            ->when($user->role === UserRole::MANAGER, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $user->accessibleUnitIds())))
            ->when($request->filled('search'), fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$request->string('search')->toString().'%')))
            ->when($request->filled('active'), fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('active', $request->boolean('active'))))
            ->when($request->filled('unit_id'), fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('unit_id', $request->integer('unit_id'))))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return StudentResource::collection($students)->response();
    }

    public function show(Request $request, StudentProfile $student): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user->role === UserRole::ADMIN
            || ($user->role === UserRole::STUDENT && $user->studentProfile?->is($student))
            || ($user->role === UserRole::MANAGER && in_array((int) $student->user?->unit_id, $user->accessibleUnitIds(), true))
            || ($user->role === UserRole::TEACHER && (int) $student->user?->unit_id === (int) $user->unit_id),
            403,
        );

        return (new StudentResource($student->load(['user:id,name,email,unit_id', 'enrollments', 'workoutPlans', 'attendances'])))->response();
    }

    public function me(Request $request): JsonResponse
    {
        $student = StudentProfile::query()->where('user_id', $request->user()->id)->firstOrFail();

        return $this->show($request, $student);
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $units = Unit::query()->where('active', true)->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))->orderBy('name')->get(['id', 'name']);

        return response()->json(['data' => ['units' => $units]]);
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        $student = DB::transaction(function () use ($data): StudentProfile {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(64), 'unit_id' => $data['unit_id'], 'role' => UserRole::STUDENT, 'active' => (bool) ($data['active'] ?? true)]);

            return StudentProfile::create(['user_id' => $user->id, ...collect($data)->except(['name', 'email', 'unit_id', 'active'])->all()]);
        });
        ActivityLog::record('created', $student, 'Aluno cadastrado.', ['attributes' => $student->only(['user_id', 'cpf'])]);
        $student->load('user');
        $token = Password::broker()->createToken($student->user);
        $student->user->notify(new PasswordSetupNotification($token));

        return (new StudentResource($student->load('user.unit')))->additional(['reset_link_sent' => true])->response()->setStatusCode(201);
    }

    public function update(UpdateStudentRequest $request, StudentProfile $student): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        $student->load('user');
        DB::transaction(function () use ($student, $data): void {
            $student->user->update(['name' => $data['name'], 'email' => $data['email'], 'unit_id' => $data['unit_id'], 'role' => UserRole::from($data['role']), 'active' => (bool) ($data['active'] ?? false)]);
            $student->update(collect($data)->except(['name', 'email', 'unit_id', 'role', 'active'])->all());
        });
        ActivityLog::record('updated', $student, 'Aluno atualizado.', ['attributes' => $student->only(['user_id', 'cpf', 'phone'])]);

        return (new StudentResource($student->fresh()->load('user.unit')))->response();
    }

    public function destroy(Request $request, StudentProfile $student): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $this->ensureUnitAccess($request, (int) $student->user?->unit_id);
        $student->load('user');
        DB::transaction(function () use ($student): void {
            $student->user?->update(['active' => false]);
            $student->user?->delete();
        });
        ActivityLog::record('deleted', $student, 'Aluno excluído logicamente.', ['deleted_at' => now()->toDateTimeString()]);

        return response()->json(['message' => 'Aluno excluído com sucesso.']);
    }

    private function ensureUnitAccess(Request $request, int $unitId): void
    {
        abort_unless($request->user()->role === UserRole::ADMIN || in_array($unitId, $request->user()->accessibleUnitIds(), true), 403);
    }
}
