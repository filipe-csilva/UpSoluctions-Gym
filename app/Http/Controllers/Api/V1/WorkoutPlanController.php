<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkoutPlanRequest;
use App\Http\Resources\Api\V1\WorkoutPlanResource;
use App\Models\ActivityLog;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Notifications\WorkoutPlanCreated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkoutPlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER, UserRole::STUDENT], true), 403);
        $plans = WorkoutPlan::query()
            ->with(['student.user:id,name', 'teacher:id,name'])
            ->when($user->role === UserRole::STUDENT, fn ($query) => $query->where('student_id', $user->studentProfile?->id))
            ->when($user->role === UserRole::TEACHER, fn ($query) => $query->where('teacher_id', $user->id))
            ->when($user->role === UserRole::MANAGER, fn ($query) => $query->whereHas('student.user', fn ($userQuery) => $userQuery->whereIn('unit_id', $user->accessibleUnitIds())))
            ->when($request->filled('student_id'), fn ($query) => $query->where('student_id', $request->integer('student_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return WorkoutPlanResource::collection($plans)->response();
    }

    public function options(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER], true), 403);
        $students = StudentProfile::query()->with('user')->whereHas('user', function ($query) use ($user): void {
            $query->where('active', true)
                ->when($user->role === UserRole::TEACHER, fn ($scope) => $scope->where('unit_id', $user->unit_id))
                ->when($user->role === UserRole::MANAGER, fn ($scope) => $scope->whereIn('unit_id', $user->accessibleUnitIds()));
        })->get()->map(fn (StudentProfile $student): array => ['id' => $student->id, 'name' => $student->user?->name])->values();
        $teachers = User::query()->where('role', UserRole::TEACHER->value)->where('active', true)
            ->when($user->role === UserRole::MANAGER, fn ($query) => $query->whereIn('unit_id', $user->accessibleUnitIds()))
            ->orderBy('name')->get(['id', 'name'])->map(fn (User $teacher): array => ['id' => $teacher->id, 'name' => $teacher->name])->values();

        return response()->json(['data' => ['students' => $students, 'teachers' => $teachers]]);
    }

    public function store(StoreWorkoutPlanRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER], true), 403);
        $data = $request->validated();
        $student = StudentProfile::query()->with('user')->findOrFail($data['student_id']);
        abort_unless($this->canAccessStudent($user, $student), 403);

        if ($user->role === UserRole::TEACHER) {
            $data['teacher_id'] = $user->id;
        } else {
            $teacher = User::query()->whereKey($data['teacher_id'])->where('role', UserRole::TEACHER->value)->where('active', true)->firstOrFail();
            abort_unless($user->role === UserRole::ADMIN || in_array((int) $teacher->unit_id, $user->accessibleUnitIds(), true), 403);
        }

        $plan = WorkoutPlan::create($data);
        ActivityLog::record('created', $plan, 'Ficha de treino criada.');
        $student->user?->notify(new WorkoutPlanCreated($plan));

        return WorkoutPlanResource::make($plan->load(['student.user', 'teacher', 'exercises.exercise']))->response()->setStatusCode(201);
    }

    public function show(Request $request, WorkoutPlan $workoutPlan): JsonResponse
    {
        abort_unless($this->canAccessPlan($request->user(), $workoutPlan), 403);

        return WorkoutPlanResource::make($workoutPlan->load(['student.user', 'teacher', 'exercises.exercise']))->response();
    }

    public function history(Request $request, StudentProfile $student): JsonResponse
    {
        abort_unless($this->canAccessStudent($request->user(), $student), 403);
        $plans = WorkoutPlan::query()->with(['teacher', 'exercises.exercise'])->where('student_id', $student->id)->latest('start_date')->paginate(20)->withQueryString();

        return WorkoutPlanResource::collection($plans)->response();
    }

    public function cancel(Request $request, WorkoutPlan $workoutPlan): JsonResponse
    {
        abort_unless($this->canAccessPlan($request->user(), $workoutPlan), 403);
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER], true), 403);
        $workoutPlan->update(['status' => 'cancelled']);
        ActivityLog::record('updated', $workoutPlan, 'Ficha de treino cancelada.');

        return WorkoutPlanResource::make($workoutPlan->fresh()->load(['student.user', 'teacher', 'exercises.exercise']))->response();
    }

    private function canAccessStudent(User $user, StudentProfile $student): bool
    {
        $student->loadMissing('user');

        return $user->role === UserRole::ADMIN
            || ($user->role === UserRole::STUDENT && (int) $student->user_id === (int) $user->id)
            || ($user->role === UserRole::TEACHER && (int) $student->user?->unit_id === (int) $user->unit_id)
            || ($user->role === UserRole::MANAGER && in_array((int) $student->user?->unit_id, $user->accessibleUnitIds(), true));
    }

    private function canAccessPlan(User $user, WorkoutPlan $plan): bool
    {
        $plan->loadMissing('student.user');

        return $this->canAccessStudent($user, $plan->student)
            && ($user->role !== UserRole::TEACHER || (int) $plan->teacher_id === (int) $user->id);
    }
}
