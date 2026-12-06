<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Requests\StoreStudentAttendanceRequest;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER, UserRole::STUDENT], true), 403);
        $items = Attendance::query()->with(['student.user:id,name', 'unit:id,name'])
            ->when($user->role === UserRole::STUDENT, fn ($query) => $query->where('student_id', $user->studentProfile?->id))
            ->when($this->isUnitScoped($user), fn ($query) => $query->whereIn('unit_id', $user->accessibleUnitIds()))
            ->when($request->filled('date'), fn ($query) => $query->whereDate('date', $request->date('date')))
            ->when($request->filled('search'), fn ($query) => $query->whereHas('student.user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$request->string('search')->toString().'%')))
            ->when($request->filled('student_id'), fn ($query) => $query->where('student_id', $request->integer('student_id')))
            ->latest('date')->latest('entry_time')->paginate(20)->withQueryString();

        return response()->json($items->through(fn (Attendance $attendance): array => $this->data($attendance)));
    }

    public function options(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER, UserRole::STUDENT], true), 403);
        $unitScoped = $this->isUnitScoped($user);
        $students = $user->role === UserRole::STUDENT
            ? collect()
            : StudentProfile::query()->with('user')
                ->whereHas('user', fn ($query) => $query->where('active', true)->when($unitScoped, fn ($scope) => $scope->whereIn('unit_id', $user->accessibleUnitIds())))
                ->get()
                ->map(fn (StudentProfile $student): array => ['id' => $student->id, 'name' => $student->user?->name])
                ->sortBy('name')
                ->values();
        $units = Unit::query()->where('active', true)->when($unitScoped, fn ($query) => $query->whereIn('id', $user->accessibleUnitIds()))->orderBy('name')->get(['id', 'name']);

        return response()->json(['data' => ['students' => $students, 'units' => $units]]);
    }

    public function history(Request $request, StudentProfile $student): JsonResponse
    {
        $this->authorizeStudent($request, $student);
        $items = Attendance::query()->with('unit')->where('student_id', $student->id)->when($request->filled('from'), fn ($query) => $query->whereDate('date', '>=', $request->date('from')))->when($request->filled('to'), fn ($query) => $query->whereDate('date', '<=', $request->date('to')))->latest('date')->latest('entry_time')->paginate(20)->withQueryString();

        return response()->json($items->through(fn (Attendance $attendance): array => $this->data($attendance)));
    }

    public function store(StoreAttendanceRequest $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER], true), 403);
        $data = $request->validated();
        $student = StudentProfile::query()->with('user')->findOrFail($data['student_id']);
        $unitId = (int) $data['unit_id'];
        abort_unless(
            $request->user()->role === UserRole::ADMIN
            || ($request->user()->role === UserRole::MANAGER && in_array($unitId, $request->user()->accessibleUnitIds(), true) && (int) $student->user?->unit_id === $unitId)
            || ($request->user()->role === UserRole::TEACHER && (int) $request->user()->unit_id === $unitId && (int) $student->user?->unit_id === $unitId),
            403,
        );
        $attendance = Attendance::create($data + ['registered_by' => $request->user()->id]);
        ActivityLog::record('created', $attendance, 'Presença registrada.');

        return response()->json(['data' => $this->data($attendance->load(['student.user', 'unit']))], 201);
    }

    public function studentStore(StoreStudentAttendanceRequest $request): JsonResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student !== null, 403);
        abort_unless(Unit::query()->whereKey($request->integer('unit_id'))->where('active', true)->exists(), 422, 'A unidade selecionada não está ativa.');
        abort_if(Attendance::query()->where('student_id', $student->id)->whereDate('date', today())->whereNull('exit_time')->exists(), 409, 'Você já possui uma presença aberta hoje.');
        $attendance = Attendance::create(['student_id' => $student->id, 'unit_id' => $request->integer('unit_id'), 'registered_by' => $request->user()->id, 'date' => today(), 'entry_time' => now()->format('H:i'), 'type' => 'regular']);
        ActivityLog::record('created', $attendance, 'Presença registrada pelo aluno.');

        return response()->json(['data' => $this->data($attendance->load(['student.user', 'unit']))], 201);
    }

    /** @return array<string, mixed> */
    private function data(Attendance $attendance): array
    {
        return ['id' => $attendance->id, 'date' => $attendance->date?->toDateString(), 'entry_time' => $attendance->entry_time, 'exit_time' => $attendance->exit_time, 'type' => $attendance->type, 'notes' => $attendance->notes, 'student' => ['id' => $attendance->student_id, 'name' => $attendance->student?->user?->name], 'unit' => ['id' => $attendance->unit_id, 'name' => $attendance->unit?->name]];
    }

    /**
     * Managers and teachers only manage attendances of the units they belong to.
     */
    private function isUnitScoped(User $user): bool
    {
        return in_array($user->role, [UserRole::MANAGER, UserRole::TEACHER], true);
    }

    private function authorizeStudent(Request $request, StudentProfile $student): void
    {
        $user = $request->user();
        $student->loadMissing('user');
        abort_unless($user->role?->value === 'admin' || ($user->role?->value === 'student' && (int) $student->user_id === (int) $user->id) || ($user->role?->value === 'manager' && in_array((int) $student->user?->unit_id, $user->accessibleUnitIds(), true)) || ($user->role?->value === 'teacher' && (int) $student->user?->unit_id === (int) $user->unit_id), 403);
    }
}
