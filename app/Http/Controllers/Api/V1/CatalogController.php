<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Exercise;
use App\Models\PhysicalAssessment;
use App\Models\Plan;
use App\Models\TeacherProfile;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function units(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER, UserRole::STUDENT], true), 403);
        $units = Unit::query()
            ->withCount('users')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function ($scope) use ($search): void {
                    $scope->where('name', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%')
                        ->orWhere('city', 'like', '%'.$search.'%');
                });
            })
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))
            ->when($request->user()->role === UserRole::STUDENT, fn ($query) => $query->whereKey($request->user()->unit_id))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return response()->json($units);
    }

    public function plans(): JsonResponse
    {
        return response()->json(Plan::query()
            ->when(request()->filled('search'), fn ($query) => $query->where('name', 'like', '%'.request()->string('search')->toString().'%'))
            ->when(request()->filled('active'), fn ($query) => $query->where('active', request()->boolean('active')))
            ->orderBy('name')->paginate(30)->withQueryString());
    }

    public function teachers(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = TeacherProfile::query()->with('user.unit')
            ->when($request->filled('search'), fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$request->string('search')->toString().'%')->orWhere('email', 'like', '%'.$request->string('search')->toString().'%')))
            ->when($request->filled('active'), fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('active', $request->boolean('active'))))
            ->when($request->filled('unit_id'), fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('unit_id', $request->integer('unit_id'))))
            ->when($user->role === UserRole::MANAGER, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $user->accessibleUnitIds())))
            ->latest()->paginate(30)->withQueryString();

        return response()->json($items);
    }

    public function employees(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = User::query()->with(['unit', 'employeeProfile'])
            ->whereIn('role', [UserRole::ADMIN->value, UserRole::MANAGER->value, UserRole::FINANCIAL->value])
            ->when($request->filled('search'), fn ($query) => $query->where(fn ($scope) => $scope->where('name', 'like', '%'.$request->string('search')->toString().'%')->orWhere('email', 'like', '%'.$request->string('search')->toString().'%')))
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->when($user->role === UserRole::MANAGER, fn ($query) => $query->where('role', UserRole::FINANCIAL->value)->whereIn('unit_id', $user->accessibleUnitIds()))
            ->orderBy('name')->paginate(30)->withQueryString();

        return response()->json($items);
    }

    public function enrollments(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = Enrollment::query()
            ->with(['student.user:id,name', 'plan:id,name', 'unit:id,name'])
            ->when($user->role === UserRole::STUDENT, fn ($query) => $query->where('student_id', $user->studentProfile?->id))
            ->when($user->role === UserRole::MANAGER, fn ($query) => $query->whereIn('unit_id', $user->accessibleUnitIds()))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return response()->json($items);
    }

    public function attendances(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = Attendance::query()
            ->with(['student.user:id,name', 'unit:id,name'])
            ->when($user->role === UserRole::STUDENT, fn ($query) => $query->where('student_id', $user->studentProfile?->id))
            ->when(in_array($user->role, [UserRole::MANAGER, UserRole::TEACHER], true), fn ($query) => $query->whereIn('unit_id', $user->accessibleUnitIds()))
            ->latest('date')
            ->paginate(30)
            ->withQueryString();

        return response()->json($items);
    }

    public function assessments(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = PhysicalAssessment::query()
            ->with(['student.user:id,name', 'teacher:id,name'])
            ->when($user->role === UserRole::STUDENT, fn ($query) => $query->where('student_id', $user->studentProfile?->id))
            ->when(in_array($user->role, [UserRole::MANAGER, UserRole::TEACHER], true), fn ($query) => $query->whereHas('student.user', fn ($userQuery) => $userQuery->whereIn('unit_id', $user->accessibleUnitIds())))
            ->latest('assessment_date')
            ->paginate(30)
            ->withQueryString();

        return response()->json($items);
    }

    public function exercises(Request $request): JsonResponse
    {
        return response()->json(Exercise::query()
            ->when($request->filled('search'), fn ($query) => $query->where(fn ($scope) => $scope->where('name', 'like', '%'.$request->string('search')->toString().'%')->orWhere('muscle_group', 'like', '%'.$request->string('search')->toString().'%')))
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->orderBy('name')->paginate(30)->withQueryString());
    }

    public function users(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::ADMIN, 403);

        return response()->json(User::query()->with('unit:id,name')->select(['id', 'name', 'email', 'role', 'unit_id', 'active'])->latest()->paginate(30));
    }
}
