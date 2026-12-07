<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\FinancialTransaction;
use App\Models\PhysicalAssessment;
use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\Unit;
use App\Models\WorkoutPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        return match ($request->user()->role?->value) {
            'teacher' => response()->json(['data' => $this->teacherSummary($request)]),
            'student' => response()->json(['data' => $this->studentSummary($request)]),
            default => response()->json(['data' => $this->managementSummary($request)]),
        };
    }

    /** @return array<string, mixed> */
    private function managementSummary(Request $request): array
    {
        $user = $request->user();
        $isManager = $user->role?->value === 'manager';
        $unitIds = $isManager ? $user->accessibleUnitIds() : [];
        $periods = ['week', 'month', '3m', '6m', 'year'];
        $studentPeriod = $request->string('student_period', '6m')->toString();
        $financialPeriod = $request->string('financial_period', '6m')->toString();
        $studentPeriod = in_array($studentPeriod, $periods, true) ? $studentPeriod : '6m';
        $financialPeriod = in_array($financialPeriod, $periods, true) ? $financialPeriod : '6m';
        $studentInterval = $this->interval($studentPeriod);
        $financialInterval = $this->interval($financialPeriod);

        $studentEvolution = collect(range($studentInterval['count'] - 1, 0))->map(function (int $stepsAgo) use ($studentInterval, $isManager, $unitIds): array {
            $date = $studentInterval['step'] === 'day' ? today()->subDays($stepsAgo) : now()->subMonths($stepsAgo);
            $start = $studentInterval['step'] === 'day' ? $date->copy()->startOfDay() : $date->copy()->startOfMonth();
            $end = $studentInterval['step'] === 'day' ? $date->copy()->endOfDay() : $date->copy()->endOfMonth();

            return [
                'label' => $studentInterval['step'] === 'day' ? $date->format('d/m') : $date->translatedFormat('M/y'),
                'total' => StudentProfile::query()->whereBetween('created_at', [$start, $end])
                    ->when($isManager, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->count(),
            ];
        })->values()->all();

        $isDaily = $financialInterval['step'] === 'day';
        $bucketFormat = $isDaily ? 'Y-m-d' : 'Y-m';
        $evolutionStart = $isDaily ? today()->subDays($financialInterval['count'] - 1)->startOfDay() : now()->subMonthsNoOverflow($financialInterval['count'] - 1)->startOfMonth();
        $evolutionEnd = $isDaily ? today()->endOfDay() : now()->endOfMonth();
        $paidByBucket = FinancialTransaction::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$evolutionStart, $evolutionEnd])
            ->when($isManager, fn ($builder) => $builder->whereIn('unit_id', $unitIds))
            ->get(['paid_at', 'transaction_type', 'amount'])
            ->groupBy(fn (FinancialTransaction $transaction): string => $transaction->paid_at->format($bucketFormat));
        $financialEvolution = collect(range($financialInterval['count'] - 1, 0))->map(function (int $stepsAgo) use ($isDaily, $bucketFormat, $paidByBucket): array {
            $date = $isDaily ? today()->subDays($stepsAgo) : now()->subMonthsNoOverflow($stepsAgo);
            $bucket = $paidByBucket->get($date->format($bucketFormat), collect());

            return [
                'label' => $isDaily ? $date->format('d/m') : $date->translatedFormat('M/y'),
                'revenue' => (float) $bucket->where('transaction_type', 'income')->sum('amount'),
                'expenses' => (float) $bucket->where('transaction_type', 'expense')->sum('amount'),
            ];
        })->values()->all();

        $units = Unit::query()->withCount(['users as students_count' => fn ($query) => $query->whereHas('studentProfile')])->where('active', true)
            ->when($isManager, fn ($query) => $query->whereIn('id', $unitIds))->orderByDesc('students_count')->get()
            ->map(fn (Unit $unit): array => ['id' => $unit->id, 'name' => $unit->name, 'students_count' => (int) $unit->students_count])->all();

        $periodStart = $financialInterval['step'] === 'day' ? today()->subDays($financialInterval['count'] - 1)->startOfDay() : now()->subMonths($financialInterval['count'] - 1)->startOfMonth();
        $periodQuery = FinancialTransaction::query()->where('status', 'paid')->whereBetween('paid_at', [$periodStart, now()->endOfDay()])->when($isManager, fn ($query) => $query->whereIn('unit_id', $unitIds));
        $periodTotals = $periodQuery->toBase()->selectRaw(
            "sum(case when transaction_type = 'income' then amount else 0 end) as revenue,
            sum(case when transaction_type = 'expense' then amount else 0 end) as expenses,
            sum(case when transaction_type = 'expense' and cost_classification = 'fixed' then amount else 0 end) as fixed_expenses,
            sum(case when transaction_type = 'expense' and cost_classification = 'variable' then amount else 0 end) as variable_expenses"
        )->first();
        $periodRevenue = (float) ($periodTotals->revenue ?? 0);
        $periodExpenses = (float) ($periodTotals->expenses ?? 0);
        $fixedExpenses = (float) ($periodTotals->fixed_expenses ?? 0);
        $variableExpenses = (float) ($periodTotals->variable_expenses ?? 0);
        $margin = $periodRevenue > 0 ? max(0, ($periodRevenue - $variableExpenses) / $periodRevenue) : 1.0;
        $upcoming = fn (string $type, int $limit): array => FinancialTransaction::query()->with('student.user')->where('transaction_type', $type)->where('status', 'pending')->whereDate('due_date', '>=', today())
            ->when($isManager, fn ($query) => $query->whereIn('unit_id', $unitIds))->orderBy('due_date')->limit($limit)->get()->map(fn (FinancialTransaction $transaction): array => $this->transactionData($transaction))->all();
        $birthdays = StudentProfile::query()->with('user')->whereNotNull('birth_date')->whereHas('user', fn ($query) => $query->where('active', true))->when($isManager, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->get()
            ->map(function (StudentProfile $student): array {
                $birthday = today()->setMonth($student->birth_date->month)->setDay($student->birth_date->day);
                if ($birthday->isBefore(today())) {
                    $birthday->addYear();
                }

                return ['name' => $student->user->name, 'date' => $birthday->toDateString(), 'age' => $student->birth_date->diffInYears($birthday)];
            })->sortBy('date')->take(5)->values()->all();
        $students = StudentProfile::query()->with('user.unit')->whereDate('created_at', today())->when($isManager, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->latest()->limit(6)->get()->map(fn (StudentProfile $student): array => ['id' => $student->id, 'name' => $student->user?->name, 'unit' => $student->user?->unit?->name])->all();
        $teachers = TeacherProfile::query()->with('user.unit')->when($isManager, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->latest()->limit(6)->get()->map(fn (TeacherProfile $teacher): array => ['id' => $teacher->id, 'name' => $teacher->user?->name, 'unit' => $teacher->user?->unit?->name])->all();
        $activeStudents = StudentProfile::query()->whereHas('user', fn ($query) => $query->where('active', true))->when($isManager, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->count();
        $inactiveStudents = StudentProfile::query()->whereHas('user', fn ($query) => $query->where('active', false))->when($isManager, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->count();
        $activeEnrollments = Enrollment::query()->where('status', 'active')->when($isManager, fn ($query) => $query->whereIn('unit_id', $unitIds))->count();
        $monthlyRevenue = FinancialTransaction::query()->where('transaction_type', 'income')->where('status', 'paid')->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->when($isManager, fn ($query) => $query->whereIn('unit_id', $unitIds))->sum('amount');
        $monthlyExpenses = FinancialTransaction::query()->where('transaction_type', 'expense')->where('status', 'paid')->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->when($isManager, fn ($query) => $query->whereIn('unit_id', $unitIds))->sum('amount');

        return [
            'dashboard_type' => 'management',
            'students' => ['active' => $activeStudents, 'inactive' => $inactiveStudents],
            'teachers_active' => TeacherProfile::query()->whereHas('user', fn ($query) => $query->where('active', true))->when($isManager, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->count(),
            'enrollments_active' => $activeEnrollments, 'monthly_revenue' => (float) $monthlyRevenue, 'monthly_expenses' => (float) $monthlyExpenses,
            'financial_period_revenue' => $periodRevenue, 'financial_period_expenses' => $periodExpenses, 'financial_period_fixed_expenses' => $fixedExpenses, 'financial_period_variable_expenses' => $variableExpenses,
            'financial_break_even' => $margin > 0 ? $fixedExpenses / $margin : $fixedExpenses, 'student_evolution' => $studentEvolution, 'financial_evolution' => $financialEvolution,
            'selected_student_period' => $studentPeriod, 'selected_financial_period' => $financialPeriod, 'students_by_unit' => $units,
            'upcoming_payables' => $upcoming('expense', 6), 'upcoming_receivables' => $upcoming('income', 6), 'upcoming_due_transactions' => $upcoming('income', 4), 'upcoming_birthdays' => $birthdays,
            'today_students_count' => StudentProfile::query()->whereDate('created_at', today())->when($isManager, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->count(),
            'today_students' => $students, 'latest_teachers' => $teachers,
            'announcements' => $this->announcements($user->role?->value, $isManager ? $unitIds : null),
            'recent_activities' => ActivityLog::query()->with('user')->when($isManager, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->latest()->limit(5)->get()->map(fn (ActivityLog $activity): array => [
                'action' => $activity->action,
                'description' => $activity->description,
                'user' => $activity->user?->name,
                'created_at' => $activity->created_at?->toISOString(),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function teacherSummary(Request $request): array
    {
        $user = $request->user();
        $present = Attendance::query()->with('student.user')->whereDate('date', today())->where('unit_id', $user->unit_id)->latest('entry_time')->get()->unique('student_id')->values()->map(fn (Attendance $attendance): array => ['student' => $attendance->student?->user?->name, 'entry_time' => $attendance->entry_time])->all();

        return ['dashboard_type' => 'teacher', 'teacher_student_count' => WorkoutPlan::query()->where('teacher_id', $user->id)->distinct('student_id')->count('student_id'), 'teacher_workout_count' => WorkoutPlan::query()->where('teacher_id', $user->id)->where('status', 'active')->count(), 'teacher_assessment_count' => PhysicalAssessment::query()->where('teacher_id', $user->id)->count(), 'teacher_attendance_count' => Attendance::query()->where('unit_id', $user->unit_id)->whereDate('date', today())->count(), 'present_students' => $present, 'announcements' => $this->announcements($user->role?->value, $user->unit_id)];
    }

    /** @return array<string, mixed> */
    private function studentSummary(Request $request): array
    {
        $user = $request->user();
        $student = $user->studentProfile;
        $workout = $student ? WorkoutPlan::query()->with(['teacher', 'exercises.exercise'])->where('student_id', $student->id)->where('status', 'active')->whereDate('start_date', '<=', today())->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()))->latest('start_date')->first() : null;
        $enrollment = $student?->enrollments()->with('plan')->where('status', 'active')->latest('end_date')->first();
        $pending = $student?->financialTransactions()->where('transaction_type', 'income')->whereIn('status', ['pending', 'overdue'])->orderBy('due_date')->get() ?? collect();

        return ['dashboard_type' => 'student', 'student_enrollment' => $enrollment ? ['id' => $enrollment->id, 'plan' => $enrollment->plan?->name] : null, 'student_pending_transactions' => $pending->map(fn (FinancialTransaction $transaction): array => $this->transactionData($transaction))->all(), 'student_attendance_count' => $student?->attendances()->whereBetween('date', [today()->startOfMonth(), today()->endOfMonth()])->count() ?? 0, 'student_workout_count' => $student?->workoutPlans()->where('status', 'active')->count() ?? 0, 'workout_plan' => $workout ? $this->workoutData($workout) : null, 'announcements' => $this->announcements($user->role?->value, $user->unit_id, $user->created_at)];
    }

    /** @return array{step: string, count: int} */
    private function interval(string $period): array
    {
        return match ($period) {
            'week' => ['step' => 'day', 'count' => 7], 'month' => ['step' => 'day', 'count' => 30], '3m' => ['step' => 'month', 'count' => 3], 'year' => ['step' => 'month', 'count' => 12], default => ['step' => 'month', 'count' => 6]
        };
    }

    /** @return list<array<string, mixed>> */
    private function announcements(?string $role, int|array|null $unitId, mixed $createdAfter = null): array
    {
        return Announcement::query()->with('unit')->where('active', true)->where(fn ($query) => $query->whereNull('start_at')->orWhere('start_at', '<=', now()))->where(fn ($query) => $query->whereNull('end_at')->orWhere('end_at', '>=', now()))->where(fn ($query) => $query->whereNull('target_role')->orWhere('target_role', 'all')->orWhere('target_role', $role))->where(function ($query) use ($unitId): void {
            $query->whereNull('unit_id');
            if (is_array($unitId)) {
                $query->orWhereIn('unit_id', $unitId);
            } else {
                $query->orWhere('unit_id', $unitId);
            }
        })->when($role === 'student', fn ($query) => $query->where(fn ($scope) => $scope->where('is_default', true)->orWhere('announcements.created_at', '>=', $createdAfter ?? now())))->latest()->limit(9)->get()->map(fn (Announcement $announcement): array => ['id' => $announcement->id, 'title' => $announcement->title, 'message' => $announcement->message, 'unit' => $announcement->unit?->name, 'start_at' => $announcement->start_at?->toISOString()])->all();
    }

    /** @return array<string, mixed> */
    private function transactionData(FinancialTransaction $transaction): array
    {
        return ['id' => $transaction->id, 'description' => $transaction->description, 'amount' => (float) $transaction->amount, 'due_date' => $transaction->due_date?->toDateString(), 'student' => $transaction->student?->user?->name];
    }

    /** @return array<string, mixed> */
    private function workoutData(WorkoutPlan $workout): array
    {
        return ['id' => $workout->id, 'name' => $workout->name, 'teacher' => $workout->teacher?->name, 'exercises' => $workout->exercises->map(fn ($item): array => ['name' => $item->exercise?->name, 'sets' => $item->sets, 'repetitions' => $item->repetitions])->all()];
    }
}
