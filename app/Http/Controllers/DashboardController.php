<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function __invoke(Request $request): View
    {
        if (in_array($request->user()->role?->value, ['teacher', 'student'], true)) {
            return app(PanelController::class)($request);
        }

        $data = $this->api->get($request, '/dashboard/summary', $request->only(['student_period', 'financial_period']))['data'] ?? [];

        return view('dashboard', [
            'activeStudents' => (int) ($data['students']['active'] ?? 0),
            'inactiveStudents' => (int) ($data['students']['inactive'] ?? 0),
            'totalTeachers' => (int) ($data['teachers_active'] ?? 0),
            'activeEnrollments' => (int) ($data['enrollments_active'] ?? 0),
            'monthlyRevenue' => (float) ($data['monthly_revenue'] ?? 0),
            'monthlyExpenses' => (float) ($data['monthly_expenses'] ?? 0),
            'financialPeriodRevenue' => (float) ($data['financial_period_revenue'] ?? 0),
            'financialPeriodExpenses' => (float) ($data['financial_period_expenses'] ?? 0),
            'financialPeriodFixedExpenses' => (float) ($data['financial_period_fixed_expenses'] ?? 0),
            'financialPeriodVariableExpenses' => (float) ($data['financial_period_variable_expenses'] ?? 0),
            'financialContributionMarginRatio' => 0,
            'financialBreakEven' => (float) ($data['financial_break_even'] ?? 0),
            'upcomingDueTransactions' => $this->transactions($data['upcoming_due_transactions'] ?? []),
            'upcomingPayables' => $this->transactions($data['upcoming_payables'] ?? []),
            'upcomingReceivables' => $this->transactions($data['upcoming_receivables'] ?? []),
            'upcomingBirthdays' => collect($data['upcoming_birthdays'] ?? [])->map(fn (array $item): array => [...$item, 'date' => Carbon::parse($item['date'])]),
            'todayStudentsCount' => (int) ($data['today_students_count'] ?? 0),
            'todayStudents' => $this->fluentCollection($data['today_students'] ?? [], fn (array $item): Fluent => new Fluent(['user' => new Fluent(['name' => $item['name'], 'unit' => new Fluent(['name' => $item['unit']])])])),
            'latestTeachers' => $this->fluentCollection($data['latest_teachers'] ?? [], fn (array $item): Fluent => new Fluent(['user' => new Fluent(['name' => $item['name'], 'unit' => new Fluent(['name' => $item['unit']])])])),
            'studentEvolution' => collect($data['student_evolution'] ?? []),
            'financialEvolution' => collect($data['financial_evolution'] ?? []),
            'selectedStudentPeriod' => $data['selected_student_period'] ?? '6m',
            'selectedFinancialPeriod' => $data['selected_financial_period'] ?? '6m',
            'studentsByUnit' => $this->fluentCollection($data['students_by_unit'] ?? [], fn (array $item): Fluent => new Fluent($item)),
            'unitGradient' => $this->unitGradient($data['students_by_unit'] ?? []),
            'recentActivities' => $this->fluentCollection($data['recent_activities'] ?? [], fn (array $item): Fluent => new Fluent([
                'action' => $this->textValue($item['action'] ?? null),
                'description' => $this->textValue($item['description'] ?? null),
                'user' => new Fluent(['name' => $this->textValue($item['user'] ?? null, 'Sistema')]),
                'created_at' => Carbon::parse($item['created_at']),
                'dashboard_color' => $this->activityColor($this->textValue($item['action'] ?? null)),
                'dashboard_icon' => $this->activityIcon($this->textValue($item['action'] ?? null)),
            ])),
        ]);
    }

    /** @param list<array<string, mixed>> $items */
    private function transactions(array $items): Collection
    {
        return collect($items)->map(fn (array $item): Fluent => new Fluent([
            'id' => $item['id'] ?? null,
            'description' => $item['description'] ?? '',
            'amount' => (float) ($item['amount'] ?? 0),
            'due_date' => Carbon::parse($item['due_date']),
            'student' => new Fluent(['user' => new Fluent(['name' => $item['student'] ?? null])]),
        ]));
    }

    /** @param list<array<string, mixed>> $items */
    private function fluentCollection(array $items, callable $mapper): Collection
    {
        return collect($items)->map($mapper);
    }

    private function textValue(mixed $value, string $default = ''): string
    {
        if ($value instanceof Fluent) {
            $value = $value->get('name') ?? $value->get('value');
        }

        return is_scalar($value) ? (string) $value : $default;
    }

    private function activityColor(string $action): string
    {
        return match ($action) {
            'login_success', 'created' => 'success',
            'logout', 'login_failed', 'login_inactive', 'deleted' => 'danger',
            'updated' => 'primary',
            default => 'warning',
        };
    }

    private function activityIcon(string $action): string
    {
        return match ($action) {
            'login_success' => 'bi-check2-circle',
            'logout' => 'bi-box-arrow-right',
            'login_failed', 'login_inactive', 'deleted' => 'bi-exclamation-triangle-fill',
            'created' => 'bi-person-plus-fill',
            'updated' => 'bi-pencil-square',
            default => 'bi-activity',
        };
    }

    /** @param list<array<string, mixed>> $units */
    private function unitGradient(array $units): string
    {
        $colors = ['#2385f5', '#28b979', '#8751e7', '#f0a500', '#ef5364'];
        $total = max(1, array_sum(array_map(static fn (array $unit): int => (int) ($unit['students_count'] ?? 0), $units)));
        $offset = 0;
        $segments = [];

        foreach ($units as $index => $unit) {
            $start = $offset;
            $offset += ((int) ($unit['students_count'] ?? 0) / $total) * 100;
            $segments[] = $colors[$index % count($colors)].' '.$start.'% '.$offset.'%';
        }

        return $segments === [] ? '#718096 0% 100%' : implode(', ', $segments);
    }
}
