<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Http\Resources\Api\V1\TeacherResource;
use App\Models\ActivityLog;
use App\Models\TeacherProfile;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\PasswordSetupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        return TeacherResource::collection($items)->response();
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);

        return response()->json(['data' => ['units' => Unit::query()->where('active', true)->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))->orderBy('name')->get(['id', 'name'])]]);
    }

    public function show(Request $request, TeacherProfile $teacher): TeacherResource
    {
        $this->authorizeTeacher($request, $teacher, 'view');

        return new TeacherResource($teacher->load('user.unit'));
    }

    public function store(StoreTeacherRequest $request, PasswordSetupService $passwordSetup): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        $teacher = DB::transaction(function () use ($data): TeacherProfile {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(64), 'unit_id' => $data['unit_id'], 'role' => UserRole::TEACHER, 'active' => true]);

            return TeacherProfile::create(['user_id' => $user->id, 'active' => true, ...collect($data)->except(['name', 'email', 'unit_id'])->all()]);
        });
        ActivityLog::record('created', $teacher, 'Instrutor cadastrado.');
        $resetLinkSent = $passwordSetup->send($teacher->user);

        return (new TeacherResource($teacher->load('user.unit')))->additional(['reset_link_sent' => $resetLinkSent])->response()->setStatusCode(201);
    }

    public function update(UpdateTeacherRequest $request, TeacherProfile $teacher): TeacherResource
    {
        $this->authorizeTeacher($request, $teacher, 'update');
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        DB::transaction(function () use ($teacher, $data): void {
            $teacher->user->update(['name' => $data['name'], 'email' => $data['email'], 'unit_id' => $data['unit_id'], 'active' => (bool) ($data['active'] ?? false)]);
            $teacher->update(collect($data)->except(['name', 'email', 'unit_id', 'active'])->all());
        });
        ActivityLog::record('updated', $teacher, 'Instrutor atualizado.');

        return new TeacherResource($teacher->fresh()->load('user.unit'));
    }

    public function destroy(Request $request, TeacherProfile $teacher): JsonResponse
    {
        $this->authorizeTeacher($request, $teacher, 'delete');
        $teacher->user->update(['active' => false]);
        $teacher->user->delete();
        ActivityLog::record('deleted', $teacher, 'Instrutor excluído logicamente.');

        return response()->json(['message' => 'Instrutor excluído com sucesso.']);
    }

    public function students(Request $request, TeacherProfile $teacher): JsonResponse
    {
        $this->authorizeTeacher($request, $teacher, 'view');

        return response()->json(['data' => $this->studentPlans($teacher->user_id)]);
    }

    public function myStudents(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::TEACHER, 403);

        return response()->json(['data' => $this->studentPlans($request->user()->id)]);
    }

    /** @return array<int, array<string, mixed>> */
    private function studentPlans(int $teacherId): array
    {
        return WorkoutPlan::query()->with('student.user.unit')->where('teacher_id', $teacherId)->latest('start_date')->get()->groupBy('student_id')->map(function ($plans): array {
            $plan = $plans->first();

            return ['student' => ['id' => $plan->student?->id, 'user' => ['name' => $plan->student?->user?->name, 'unit' => $plan->student?->user?->unit ? ['name' => $plan->student->user->unit->name] : null]], 'plan' => ['id' => $plan->id, 'name' => $plan->name, 'start_date' => $plan->start_date?->toDateString(), 'end_date' => $plan->end_date?->toDateString()]];
        })->values()->all();
    }

    private function authorizeTeacher(Request $request, TeacherProfile $teacher, string $ability): void
    {
        $teacher->loadMissing('user');
        abort_unless($request->user()->can($ability, $teacher), 403);
    }

    private function ensureUnitAccess(Request $request, int $unitId): void
    {
        abort_unless($request->user()->role === UserRole::ADMIN || in_array($unitId, $request->user()->accessibleUnitIds(), true), 403);
    }
}
