<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function __invoke(Request $request): View
    {
        $data = $this->api->get($request, '/dashboard/summary')['data'] ?? [];
        $announcements = $this->announcements($data['announcements'] ?? []);
        $role = $request->user()->role?->value;

        if ($role === 'teacher' && $request->routeIs('dashboard')) {
            return view('teacher-dashboard', [
                'announcements' => $announcements,
                'presentStudents' => collect($data['present_students'] ?? [])->map(fn (array $item): Fluent => new Fluent(['student' => new Fluent(['user' => new Fluent(['name' => $item['student']])]), 'entry_time' => $item['entry_time']])),
                'teacherStudentCount' => (int) ($data['teacher_student_count'] ?? 0),
                'teacherWorkoutCount' => (int) ($data['teacher_workout_count'] ?? 0),
                'teacherAssessmentCount' => (int) ($data['teacher_assessment_count'] ?? 0),
                'teacherAttendanceCount' => (int) ($data['teacher_attendance_count'] ?? 0),
            ]);
        }

        if ($role === 'student' && $request->routeIs('dashboard')) {
            $enrollment = $data['student_enrollment'] ?? null;

            return view('student-dashboard', [
                'announcements' => $announcements,
                'workoutPlan' => $this->workout($data['workout_plan'] ?? null),
                'studentEnrollment' => $enrollment === null ? null : new Fluent(['plan' => new Fluent(['name' => $enrollment['plan']])]),
                'studentPendingTransactions' => $this->transactions($data['student_pending_transactions'] ?? []),
                'studentAttendanceCount' => (int) ($data['student_attendance_count'] ?? 0),
                'studentWorkoutCount' => (int) ($data['student_workout_count'] ?? 0),
            ]);
        }

        return view('panel', [
            'announcements' => $this->paginator($announcements->all()),
            'presentStudents' => collect($data['present_students'] ?? [])->map(fn (array $item): Fluent => new Fluent(['student' => new Fluent(['user' => new Fluent(['name' => $item['student']])]), 'entry_time' => $item['entry_time']])),
            'workoutPlan' => $this->workout($data['workout_plan'] ?? null),
        ]);
    }

    /** @param list<array<string, mixed>> $items */
    private function announcements(array $items): Collection
    {
        return collect(array_map(static fn (array $item): Fluent => new Fluent(['id' => $item['id'] ?? null, 'title' => $item['title'] ?? '', 'message' => $item['message'] ?? '', 'unit' => new Fluent(['name' => $item['unit'] ?? null]), 'start_at' => isset($item['start_at']) ? Carbon::parse($item['start_at']) : null]), $items));
    }

    /** @param list<array<string, mixed>> $items */
    private function transactions(array $items): Collection
    {
        return collect(array_map(static fn (array $item): Fluent => new Fluent(['description' => $item['description'] ?? '', 'amount' => (float) ($item['amount'] ?? 0), 'due_date' => Carbon::parse($item['due_date'])]), $items));
    }

    private function workout(?array $item): ?Fluent
    {
        if ($item === null) {
            return null;
        }

        return new Fluent(['name' => $item['name'], 'teacher' => new Fluent(['name' => $item['teacher']]), 'exercises' => collect($item['exercises'] ?? [])->map(fn (array $exercise): Fluent => new Fluent(['exercise' => new Fluent(['name' => $exercise['name']]), 'sets' => $exercise['sets'], 'repetitions' => $exercise['repetitions']]))]);
    }

    /** @param list<Fluent> $items */
    private function paginator(array $items): LengthAwarePaginator
    {
        return new LengthAwarePaginator($items, count($items), 9, 1, ['path' => request()->url()]);
    }
}
