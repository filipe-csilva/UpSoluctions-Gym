<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\FinancialTransaction;
use App\Models\PhysicalAssessment;
use App\Models\StudentProfile;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $payload = $this->payload($request);

        return response()->json(['period' => $payload['period'], 'students' => $payload['students'], 'income_paid' => $payload['income'], 'expenses_paid' => $payload['expenses'], 'overdue' => $payload['overdue']]);
    }

    public function index(Request $request): JsonResponse
    {
        $payload = $this->payload($request);

        return response()->json($payload);
    }

    public function export(Request $request): JsonResponse
    {
        return response()->json($this->payload($request));
    }

    public function pdf(Request $request): JsonResponse
    {
        return response()->json($this->payload($request));
    }

    public function excel(Request $request): JsonResponse
    {
        return response()->json($this->payload($request));
    }

    /** @return array<string, mixed> */
    private function payload(Request $request): array
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $from = $request->date('from')?->startOfDay() ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfMonth();
        $type = in_array($request->string('type')->toString(), ['financial', 'cash_flow', 'overdue_installments', 'students', 'enrollments', 'attendance', 'assessments'], true) ? $request->string('type')->toString() : 'financial';
        $unitId = $request->integer('unit_id') ?: null;
        $unitIds = $request->user()->role?->value === 'manager' ? $request->user()->accessibleUnitIds() : null;
        $selectedUnit = $unitId === null
            ? null
            : Unit::query()->when($unitIds !== null, fn ($query) => $query->whereIn('id', $unitIds))->find($unitId);
        abort_unless($unitId === null || $selectedUnit !== null, 404);
        $report = $this->report($type, $from, $to, $unitId, $unitIds);
        $financial = FinancialTransaction::query()->whereBetween('due_date', [$from->toDateString(), $to->toDateString()])->when($unitId, fn ($query) => $query->where('unit_id', $unitId))->when($unitIds !== null, fn ($query) => $query->whereIn('unit_id', $unitIds));

        return ['period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()], 'type' => $type, 'title' => $this->title($type), 'unit_name' => $selectedUnit?->name ?? 'Todas as unidades', 'units' => Unit::query()->where('active', true)->when($unitIds !== null, fn ($query) => $query->whereIn('id', $unitIds))->orderBy('name')->get(['id', 'name']), 'headers' => $report['headers'], 'rows' => $report['rows'], 'students' => StudentProfile::query()->whereBetween('created_at', [$from, $to])->when($unitId, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->where('unit_id', $unitId)))->when($unitIds !== null, fn ($query) => $query->whereHas('user', fn ($userQuery) => $userQuery->whereIn('unit_id', $unitIds)))->count(), 'enrollments' => Enrollment::query()->whereBetween('created_at', [$from, $to])->when($unitId, fn ($query) => $query->where('unit_id', $unitId))->when($unitIds !== null, fn ($query) => $query->whereIn('unit_id', $unitIds))->count(), 'attendance' => Attendance::query()->whereBetween('date', [$from->toDateString(), $to->toDateString()])->when($unitId, fn ($query) => $query->where('unit_id', $unitId))->when($unitIds !== null, fn ($query) => $query->whereIn('unit_id', $unitIds))->count(), 'income' => (clone $financial)->where('transaction_type', 'income')->where('status', 'paid')->sum('amount'), 'expenses' => (clone $financial)->where('transaction_type', 'expense')->where('status', 'paid')->sum('amount'), 'overdue' => (clone $financial)->whereIn('status', ['overdue', 'pending'])->whereDate('due_date', '<', today())->sum('amount')];
    }

    /** @return array{headers: list<string>, rows: list<list<mixed>>} */
    private function report(string $type, $from, $to, ?int $unitId, ?array $unitIds): array
    {
        if ($type === 'students') {
            $items = StudentProfile::query()->with('user.unit')->whereBetween('created_at', [$from, $to])->when($unitId, fn ($query) => $query->whereHas('user', fn ($q) => $q->where('unit_id', $unitId)))->when($unitIds !== null, fn ($query) => $query->whereHas('user', fn ($q) => $q->whereIn('unit_id', $unitIds)))->latest()->get();

            return ['headers' => ['Nome', 'E-mail', 'Unidade', 'Cadastro'], 'rows' => $items->map(fn (StudentProfile $item): array => [$item->user?->name ?? '-', $item->user?->email ?? '-', $item->user?->unit?->name ?? '-', $item->created_at?->format('d/m/Y') ?? '-'])->all()];
        }
        if ($type === 'enrollments') {
            $items = Enrollment::query()->with(['student.user', 'plan', 'unit'])->whereBetween('created_at', [$from, $to])->when($unitId, fn ($query) => $query->where('unit_id', $unitId))->when($unitIds !== null, fn ($query) => $query->whereIn('unit_id', $unitIds))->latest()->get();

            return ['headers' => ['Aluno', 'Plano', 'Unidade', 'Início', 'Fim', 'Status'], 'rows' => $items->map(fn (Enrollment $item): array => [$item->student?->user?->name ?? '-', $item->plan?->name ?? '-', $item->unit?->name ?? '-', $item->start_date?->format('d/m/Y') ?? '-', $item->end_date?->format('d/m/Y') ?? '-', $this->enrollmentStatusLabel($item->status)])->all()];
        }
        if ($type === 'attendance') {
            $items = Attendance::query()->with(['student.user', 'unit'])->whereBetween('date', [$from->toDateString(), $to->toDateString()])->when($unitId, fn ($query) => $query->where('unit_id', $unitId))->when($unitIds !== null, fn ($query) => $query->whereIn('unit_id', $unitIds))->latest('date')->get();

            return ['headers' => ['Aluno', 'Unidade', 'Data', 'Entrada', 'Saída'], 'rows' => $items->map(fn (Attendance $item): array => [$item->student?->user?->name ?? '-', $item->unit?->name ?? '-', $item->date?->format('d/m/Y') ?? '-', $item->entry_time ?? '-', $item->exit_time ?? '-'])->all()];
        }
        if ($type === 'assessments') {
            $items = PhysicalAssessment::query()->with(['student.user.unit', 'teacher'])->whereBetween('assessment_date', [$from->toDateString(), $to->toDateString()])->when($unitId, fn ($query) => $query->whereHas('student.user', fn ($q) => $q->where('unit_id', $unitId)))->when($unitIds !== null, fn ($query) => $query->whereHas('student.user', fn ($q) => $q->whereIn('unit_id', $unitIds)))->latest('assessment_date')->get();

            return ['headers' => ['Aluno', 'Unidade', 'Data', 'Altura', 'Peso', 'IMC', 'Instrutor'], 'rows' => $items->map(fn (PhysicalAssessment $item): array => [$item->student?->user?->name ?? '-', $item->student?->user?->unit?->name ?? '-', $item->assessment_date?->format('d/m/Y') ?? '-', $item->height.' m', $item->weight.' kg', $item->bmi ?? '-', $item->teacher?->name ?? '-'])->all()];
        }
        $items = FinancialTransaction::query()->with(['student.user', 'unit', 'enrollment.plan'])->when($type === 'cash_flow', fn ($query) => $query->where('status', 'paid')->whereNotNull('paid_at')->whereBetween('paid_at', [$from, $to]))->when($type !== 'cash_flow', fn ($query) => $query->whereBetween('due_date', [$from->toDateString(), $to->toDateString()]))->when($unitId, fn ($query) => $query->where('unit_id', $unitId))->when($unitIds !== null, fn ($query) => $query->whereIn('unit_id', $unitIds))->when($type === 'overdue_installments', fn ($query) => $query->whereIn('status', ['pending', 'overdue'])->whereDate('due_date', '<', today()))->orderBy('due_date')->get();

        if ($type === 'cash_flow') {
            return ['headers' => ['Data', 'Descrição', 'Aluno', 'Unidade', 'Tipo', 'Valor', 'Forma de pagamento'], 'rows' => $items->map(fn (FinancialTransaction $item): array => [$item->paid_at?->format('d/m/Y H:i') ?? '-', $item->description, $item->student?->user?->name ?? '-', $item->unit?->name ?? '-', $this->transactionTypeLabel($item->transaction_type), (string) $item->amount, $this->paymentMethodLabel($item->payment_method)])->all()];
        }
        if ($type === 'overdue_installments') {
            return ['headers' => ['Aluno', 'Plano', 'Unidade', 'Vencimento', 'Dias em atraso', 'Valor', 'Status'], 'rows' => $items->map(fn (FinancialTransaction $item): array => [$item->student?->user?->name ?? '-', $item->enrollment?->plan?->name ?? '-', $item->unit?->name ?? '-', $item->due_date?->format('d/m/Y') ?? '-', $item->due_date?->diffInDays(today()) ?? 0, (string) $item->amount, 'Vencido'])->all()];
        }

        return ['headers' => ['Descrição', 'Aluno', 'Vencimento', 'Valor', 'Tipo', 'Status'], 'rows' => $items->map(fn (FinancialTransaction $item): array => [$item->description, $item->student?->user?->name ?? '-', $item->due_date?->format('d/m/Y') ?? '-', (string) $item->amount, $this->transactionTypeLabel($item->transaction_type), $this->transactionStatusLabel($item->status, $item->due_date?->isBefore(today()) ?? false)])->all()];
    }

    private function transactionTypeLabel(?string $type): string
    {
        return ['income' => 'Receita', 'expense' => 'Despesa'][$type] ?? ucfirst((string) $type);
    }

    private function transactionStatusLabel(?string $status, bool $isPastDue = false): string
    {
        if ($isPastDue && in_array($status, ['pending', 'overdue'], true)) {
            return 'Vencido';
        }

        return ['paid' => 'Pago', 'pending' => 'Pendente', 'overdue' => 'Em atraso', 'cancelled' => 'Cancelado'][$status] ?? ucfirst((string) $status);
    }

    private function paymentMethodLabel(?string $method): string
    {
        return ['cash' => 'Dinheiro', 'pix' => 'PIX', 'credit_card' => 'Cartão de crédito', 'debit_card' => 'Cartão de débito', 'bank_transfer' => 'Transferência bancária', 'other' => 'Outro'][$method] ?? ($method ? ucfirst(str_replace('_', ' ', $method)) : '-');
    }

    private function enrollmentStatusLabel(?string $status): string
    {
        return ['active' => 'Ativa', 'completed' => 'Concluída', 'cancelled' => 'Cancelada', 'pending' => 'Pendente'][$status] ?? ucfirst((string) $status);
    }

    private function title(string $type): string
    {
        return ['financial' => 'Relatório financeiro', 'cash_flow' => 'Relatório de fluxo de caixa', 'overdue_installments' => 'Relatório de parcelas vencidas', 'students' => 'Relatório de alunos', 'enrollments' => 'Relatório de matrículas', 'attendance' => 'Relatório de presença', 'assessments' => 'Relatório de avaliações físicas'][$type] ?? 'Relatório';
    }
}
