<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePhysicalAssessmentRequest;
use App\Models\ActivityLog;
use App\Models\PhysicalAssessment;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\PhysicalAssessmentCreated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PhysicalAssessmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER, UserRole::STUDENT], true), 403);
        $items = PhysicalAssessment::query()->with(['student.user', 'teacher'])
            ->when($this->isUnitScoped($user), fn ($query) => $query->whereHas('student.user', fn ($studentQuery) => $studentQuery->whereIn('unit_id', $user->accessibleUnitIds())))
            ->when($user->role === UserRole::STUDENT, fn ($query) => $query->where('student_id', $user->studentProfile?->id))
            ->when($request->filled('student_id'), fn ($query) => $query->where('student_id', $request->integer('student_id')))
            ->latest('assessment_date')->paginate(15)->withQueryString();

        return response()->json($items->through(fn (PhysicalAssessment $assessment): array => $this->data($assessment)));
    }

    public function options(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->isStaff($user), 403);
        $unitScoped = $this->isUnitScoped($user);
        $students = StudentProfile::query()->with('user')->when($unitScoped, fn ($query) => $query->whereHas('user', fn ($studentQuery) => $studentQuery->whereIn('unit_id', $user->accessibleUnitIds())))->get();
        $teachers = User::query()->where('role', UserRole::TEACHER->value)->where('active', true)->when($unitScoped, fn ($query) => $query->whereIn('unit_id', $user->accessibleUnitIds()))->orderBy('name')->get(['id', 'name']);

        return response()->json(['data' => ['students' => $students->map(fn (StudentProfile $student): array => ['id' => $student->id, 'name' => $student->user?->name]), 'teachers' => $teachers]]);
    }

    public function store(StorePhysicalAssessmentRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->isStaff($user), 403);
        $data = $request->validated();
        $student = StudentProfile::query()->with('user')->findOrFail($data['student_id']);
        $this->authorizeStudent($request, $student);
        if ($user->role === UserRole::TEACHER) {
            $data['teacher_id'] = $user->id;
        } else {
            $teacher = User::query()->whereKey($data['teacher_id'])->where('role', UserRole::TEACHER->value)->where('active', true)->first();
            if ($teacher === null) {
                throw ValidationException::withMessages(['teacher_id' => 'Selecione um instrutor ativo.']);
            }
            abort_unless($user->role === UserRole::ADMIN || in_array((int) $teacher->unit_id, $user->accessibleUnitIds(), true), 403);
        }
        if (empty($data['bmi'])) {
            $data['bmi'] = round($data['weight'] / ($data['height'] ** 2), 2);
        }
        $assessment = PhysicalAssessment::create($data);
        ActivityLog::record('created', $assessment, 'Avaliação física criada.');
        $assessment->load('student.user');
        $assessment->student?->user?->notify(new PhysicalAssessmentCreated($assessment));

        return response()->json(['data' => $this->data($assessment->load(['student.user', 'teacher']))], 201);
    }

    public function history(Request $request, StudentProfile $student): JsonResponse
    {
        $this->authorizeStudent($request, $student);

        return response()->json(['data' => PhysicalAssessment::query()->with('teacher')->where('student_id', $student->id)->latest('assessment_date')->get()->map(fn (PhysicalAssessment $assessment): array => $this->data($assessment))->all(), 'student' => ['id' => $student->id, 'user' => ['name' => $student->user?->name]]]);
    }

    public function comparison(Request $request, StudentProfile $student): JsonResponse
    {
        $this->authorizeStudent($request, $student);

        return response()->json(['data' => PhysicalAssessment::query()->with('teacher')->where('student_id', $student->id)->latest('assessment_date')->get()->reverse()->values()->map(fn (PhysicalAssessment $assessment): array => $this->data($assessment))->all(), 'student' => ['id' => $student->id, 'user' => ['name' => $student->user?->name]]]);
    }

    /** @return array<string, mixed> */
    private function data(PhysicalAssessment $assessment): array
    {
        return ['id' => $assessment->id, 'student_id' => $assessment->student_id, 'assessment_date' => $assessment->assessment_date?->toDateString(), 'height' => $assessment->height, 'weight' => $assessment->weight, 'body_fat' => $assessment->body_fat, 'muscle_mass' => $assessment->muscle_mass, 'bmi' => $assessment->bmi, 'waist' => $assessment->waist, 'abdomen' => $assessment->abdomen, 'hip' => $assessment->hip, 'chest' => $assessment->chest, 'arm' => $assessment->arm, 'thigh' => $assessment->thigh, 'notes' => $assessment->notes, 'student' => $assessment->student ? ['id' => $assessment->student->id, 'user' => ['name' => $assessment->student->user?->name]] : null, 'teacher' => $assessment->teacher ? ['id' => $assessment->teacher->id, 'name' => $assessment->teacher->name] : null];
    }

    private function authorizeStudent(Request $request, StudentProfile $student): void
    {
        $user = $request->user();
        $student->loadMissing('user');

        abort_unless(
            $user->role === UserRole::ADMIN
            || ($user->role === UserRole::STUDENT && (int) $student->user_id === (int) $user->id)
            || ($this->isUnitScoped($user) && in_array((int) $student->user?->unit_id, $user->accessibleUnitIds(), true)),
            403,
        );
    }

    private function isStaff(User $user): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER], true);
    }

    /**
     * Managers and teachers only reach the assessments of students from their units.
     */
    private function isUnitScoped(User $user): bool
    {
        return in_array($user->role, [UserRole::MANAGER, UserRole::TEACHER], true);
    }
}
