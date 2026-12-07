<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\FinancialTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StudentAccessService
{
    /**
     * Activate or deactivate students according to their enrollment and payment situation.
     *
     * @param  array<int, int>|null  $studentIds  Limit the sync to these student profiles; null syncs every student.
     */
    public function syncStudentStatuses(?array $studentIds = null): int
    {
        $activeEnrollments = $this->studentIdsWithActiveEnrollment($studentIds);
        $overduePayments = $this->studentIdsWithOverduePayment($studentIds);
        $latestPayments = $this->latestPaymentByStudent($studentIds);
        $updatedCount = 0;

        User::query()
            ->where('role', 'student')
            ->whereHas('studentProfile', fn (Builder $query) => $query->when($studentIds !== null, fn (Builder $scope) => $scope->whereIn('id', $studentIds)))
            ->with('studentProfile:id,user_id')
            ->chunkById(500, function (Collection $users) use ($activeEnrollments, $overduePayments, $latestPayments, &$updatedCount): void {
                foreach ($users as $user) {
                    $studentId = $user->studentProfile->id;
                    $hasActiveEnrollment = isset($activeEnrollments[$studentId]);
                    $hasOverduePayment = $hasActiveEnrollment && isset($overduePayments[$studentId]);
                    $latestPaidAt = $latestPayments[$studentId] ?? null;
                    $hasStalePayment = $latestPaidAt !== null && Carbon::parse($latestPaidAt)->lt(now()->subDays(30));
                    $shouldBeActive = $hasActiveEnrollment && ! $hasOverduePayment && ! $hasStalePayment;

                    if ($user->active === $shouldBeActive) {
                        continue;
                    }

                    $user->update(['active' => $shouldBeActive]);
                    $updatedCount++;
                    ActivityLog::record(
                        'updated',
                        $user,
                        $shouldBeActive
                            ? 'Aluno ativado automaticamente após vinculação de plano.'
                            : ($hasActiveEnrollment
                                ? 'Aluno inativado automaticamente por pendência financeira.'
                                : 'Aluno inativado automaticamente por não possuir plano ativo.'),
                    );
                }
            });

        return $updatedCount;
    }

    public function deactivateOverdueStudents(): int
    {
        return $this->syncStudentStatuses();
    }

    /**
     * @param  array<int, int>|null  $studentIds
     * @return array<int, true>
     */
    private function studentIdsWithActiveEnrollment(?array $studentIds): array
    {
        return Enrollment::query()
            ->when($studentIds !== null, fn (Builder $query) => $query->whereIn('student_id', $studentIds))
            ->where('status', 'active')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->distinct()
            ->pluck('student_id')
            ->mapWithKeys(fn (int $studentId): array => [$studentId => true])
            ->all();
    }

    /**
     * @param  array<int, int>|null  $studentIds
     * @return array<int, true>
     */
    private function studentIdsWithOverduePayment(?array $studentIds): array
    {
        return $this->incomeFor($studentIds)
            ->whereIn('status', ['pending', 'overdue'])
            ->whereDate('due_date', '<', today())
            ->distinct()
            ->pluck('student_id')
            ->mapWithKeys(fn (int $studentId): array => [$studentId => true])
            ->all();
    }

    /**
     * @param  array<int, int>|null  $studentIds
     * @return array<int, string>
     */
    private function latestPaymentByStudent(?array $studentIds): array
    {
        return $this->incomeFor($studentIds)
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->groupBy('student_id')
            ->selectRaw('student_id, max(paid_at) as latest_paid_at')
            ->pluck('latest_paid_at', 'student_id')
            ->all();
    }

    /**
     * @param  array<int, int>|null  $studentIds
     * @return Builder<FinancialTransaction>
     */
    private function incomeFor(?array $studentIds): Builder
    {
        return FinancialTransaction::query()
            ->whereNotNull('student_id')
            ->when($studentIds !== null, fn (Builder $query) => $query->whereIn('student_id', $studentIds))
            ->where('transaction_type', 'income');
    }
}
