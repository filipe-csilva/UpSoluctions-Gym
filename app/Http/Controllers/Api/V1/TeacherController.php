<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Models\ActivityLog;
use App\Models\TeacherProfile;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkoutPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class TeacherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $items = TeacherProfile::query()->with('user.unit')
            ->when($request->filled('search'), fn ($query) => $query->where(function ($scope) use ($request): void {
                $search = $request->string('search')->toString();
                $scope->where('cpf', 'like', '%'.$search.'%')->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
            }))
            ->when($request->filled('active'), fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('active', $request->boolean('active'))))
            ->when($request->filled('unit_id'), fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('unit_id', $request->integer('unit_id'))))
            ->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $request->user()->accessibleUnitIds())))
            ->latest()->paginate(30)->withQueryString();

        return response()->json($items->through(fn (TeacherProfile $teacher): array => $this->data($teacher)));
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);

        return response()->json(['data' => ['units' => Unit::query()->where('active', true)->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))->orderBy('name')->get(['id', 'name'])]]);
    }

    public function show(Request $request, TeacherProfile $teacher): JsonResponse
    {
        $this->authorizeTeacher($request, $teacher);

        return response()->json(['data' => $this->data($teacher->load('user.unit'))]);
    }

    public function store(StoreTeacherRequest $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        $teacher = DB::transaction(function () use ($data): TeacherProfile {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(64), 'unit_id' => $data['unit_id'], 'role' => UserRole::TEACHER, 'active' => true]);

            return TeacherProfile::create(['user_id' => $user->id, 'active' => true, ...collect($data)->except(['name', 'email', 'unit_id'])->all()]);
        });
        ActivityLog::record('created', $teacher, 'Instrutor cadastrado.');

        return response()->json(['data' => $this->data($teacher->load('user.unit')), 'reset_link_sent' => Password::sendResetLink(['email' => $data['email']]) === Password::RESET_LINK_SENT], 201);
    }

    public function update(UpdateTeacherRequest $request, TeacherProfile $teacher): JsonResponse
    {
        $this->authorizeTeacher($request, $teacher, true);
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        DB::transaction(function () use ($teacher, $data): void {
            $teacher->user->update(['name' => $data['name'], 'email' => $data['email'], 'unit_id' => $data['unit_id'], 'active' => (bool) ($data['active'] ?? false)]);
            $teacher->update(collect($data)->except(['name', 'email', 'unit_id', 'active'])->all());
        });
        ActivityLog::record('updated', $teacher, 'Instrutor atualizado.');

        return response()->json(['data' => $this->data($teacher->fresh()->load('user.unit'))]);
    }

    public function destroy(Request $request, TeacherProfile $teacher): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::ADMIN, 403);
        $teacher->load('user');
        $teacher->user->update(['active' => false]);
        $teacher->user->delete();
        ActivityLog::record('deleted', $teacher, 'Instrutor excluído logicamente.');

        return response()->json(['message' => 'Instrutor excluído com sucesso.']);
    }

    public function students(Request $request, TeacherProfile $teacher): JsonResponse
    {
        $this->authorizeTeacher($request, $teacher);

        return response()->json(['data' => $this->studentPlans($teacher->user_id)]);
    }

    public function myStudents(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::TEACHER, 403);

        return response()->json(['data' => $this->studentPlans($request->user()->id)]);
    }

    /** @return array<string, mixed> */
    private function data(TeacherProfile $teacher): array
    {
        return ['id' => $teacher->id, 'cpf' => $teacher->cpf, 'birth_date' => $teacher->birth_date?->toDateString(), 'phone' => $teacher->phone, 'gender' => $teacher->gender, 'address' => $teacher->address, 'number' => $teacher->number, 'neighborhood' => $teacher->neighborhood, 'city' => $teacher->city, 'state' => $teacher->state, 'zip_code' => $teacher->zip_code, 'notes' => $teacher->notes, 'user' => ['id' => $teacher->user?->id, 'name' => $teacher->user?->name, 'email' => $teacher->user?->email, 'active' => $teacher->user?->active, 'unit_id' => $teacher->user?->unit_id, 'unit' => $teacher->user?->unit ? ['id' => $teacher->user->unit->id, 'name' => $teacher->user->unit->name] : null]];
    }

    /** @return array<int, array<string, mixed>> */
    private function studentPlans(int $teacherId): array
    {
        return WorkoutPlan::query()->with('student.user.unit')->where('teacher_id', $teacherId)->latest('start_date')->get()->groupBy('student_id')->map(function ($plans): array {
            $plan = $plans->first();

            return ['student' => ['id' => $plan->student?->id, 'user' => ['name' => $plan->student?->user?->name, 'unit' => $plan->student?->user?->unit ? ['name' => $plan->student->user->unit->name] : null]], 'plan' => ['id' => $plan->id, 'name' => $plan->name, 'start_date' => $plan->start_date?->toDateString(), 'end_date' => $plan->end_date?->toDateString()]];
        })->values()->all();
    }

    private function authorizeTeacher(Request $request, TeacherProfile $teacher, bool $forUpdate = false): void
    {
        $teacher->loadMissing('user');
        abort_unless($request->user()->role === UserRole::ADMIN || ($request->user()->role === UserRole::MANAGER && in_array((int) $teacher->user?->unit_id, $request->user()->accessibleUnitIds(), true)) || (! $forUpdate && $request->user()->id === $teacher->user_id), 403);
    }

    private function ensureUnitAccess(Request $request, int $unitId): void
    {
        abort_unless($request->user()->role === UserRole::ADMIN || in_array($unitId, $request->user()->accessibleUnitIds(), true), 403);
    }
}
