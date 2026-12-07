<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\MarkFinancialTransactionPaidRequest;
use App\Http\Requests\StoreFinancialTransactionRequest;
use App\Http\Requests\UpdateFinancialTransactionRequest;
use App\Http\Resources\Api\V1\FinancialTransactionResource;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\FinancialTransaction;
use App\Models\GeneralSetting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialTransactionController extends Controller
{
    public function options(Request $request): JsonResponse
    {
        $this->authorizeManagement($request);

        return response()->json(['data' => ['units' => Unit::query()->where('active', true)->when($this->isUnitScoped($request->user()), fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))->orderBy('name')->get(['id', 'name']), 'enrollments' => Enrollment::query()->with(['student.user', 'plan'])->where('status', 'active')->when($this->isUnitScoped($request->user()), fn ($query) => $query->whereIn('unit_id', $request->user()->accessibleUnitIds()))->get()->map(fn (Enrollment $enrollment): array => ['id' => $enrollment->id, 'student' => $enrollment->student?->user?->name, 'plan' => $enrollment->plan?->name, 'unit_id' => $enrollment->unit_id])]]);
    }

    public function show(Request $request, FinancialTransaction $financial): JsonResponse
    {
        $this->authorizeTransaction($request, $financial);

        return response()->json(['data' => (new FinancialTransactionResource($financial->load(['student.user', 'unit'])))->resolve($request)]);
    }

    public function cashFlow(Request $request): JsonResponse
    {
        $this->authorizeManagement($request);
        $from = $request->date('from')?->startOfDay() ?? today()->startOfDay();
        $to = $request->date('to')?->endOfDay() ?? today()->endOfDay();
        $movements = FinancialTransaction::query()->with(['student.user', 'unit'])->where('status', 'paid')->whereNotNull('paid_at')->whereBetween('paid_at', [$from, $to])->when($this->isUnitScoped($request->user()), fn ($query) => $query->whereIn('unit_id', $request->user()->accessibleUnitIds()))->latest('paid_at')->get();
        $dailySummary = [];
        for ($cursor = $from->copy()->startOfDay(); $cursor->lte($to); $cursor->addDay()) {
            $day = $movements->filter(fn (FinancialTransaction $transaction): bool => $transaction->paid_at?->toDateString() === $cursor->toDateString());
            $income = (float) $day->where('transaction_type', 'income')->sum('amount');
            $expenses = (float) $day->where('transaction_type', 'expense')->sum('amount');
            $dailySummary[] = ['date' => $cursor->toDateString(), 'income' => $income, 'expenses' => $expenses, 'balance' => $income - $expenses];
        }

        return response()->json(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'summary' => ['income' => (float) $movements->where('transaction_type', 'income')->sum('amount'), 'expenses' => (float) $movements->where('transaction_type', 'expense')->sum('amount'), 'balance' => (float) $movements->where('transaction_type', 'income')->sum('amount') - (float) $movements->where('transaction_type', 'expense')->sum('amount'), 'movements' => $movements->count()], 'daily_summary' => $dailySummary, 'movements' => FinancialTransactionResource::collection($movements)->resolve($request)]);
    }

    public function audit(Request $request, FinancialTransaction $financial): JsonResponse
    {
        $this->authorizeTransaction($request, $financial);

        return response()->json(['data' => ActivityLog::query()->with('user')->where('subject_type', FinancialTransaction::class)->where('subject_id', $financial->id)->latest()->get()->map(fn (ActivityLog $audit): array => ['action' => $audit->action, 'description' => $audit->description, 'created_at' => $audit->created_at?->toISOString(), 'user' => $audit->user?->name])->all()]);
    }

    public function receipt(Request $request, FinancialTransaction $financial): JsonResponse
    {
        $this->authorizeTransaction($request, $financial);
        abort_unless($financial->status === 'paid', 404);
        $settings = GeneralSetting::values();

        return response()->json(['data' => (new FinancialTransactionResource($financial->load(['student.user', 'unit'])))->resolve($request), 'settings' => ['company_name' => $settings['company_name'] ?? config('app.name', 'GymControl'), 'company_document' => $settings['company_document'] ?? '', 'company_phone' => $settings['company_phone'] ?? ''], 'project_name' => config('app.name', 'GymControl')]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::FINANCIAL, UserRole::STUDENT], true), 403);
        $baseQuery = FinancialTransaction::query()
            ->with(['student.user:id,name', 'unit:id,name'])
            ->when($user->role === UserRole::STUDENT, fn ($query) => $query->where('student_id', $user->studentProfile?->id))
            ->when($this->isUnitScoped($user), fn ($query) => $query->whereIn('unit_id', $user->accessibleUnitIds()))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('type'), fn ($query) => $query->where('transaction_type', $request->string('type')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function ($scope) use ($search): void {
                    $scope->where('description', 'like', "%{$search}%")
                        ->orWhereHas('student.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('from'), fn ($query) => $query->whereDate('due_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('due_date', '<=', $request->date('to')))
            ->latest('due_date');
        $summary = [
            'income' => (clone $baseQuery)->where('transaction_type', 'income')->sum('amount'),
            'expenses' => (clone $baseQuery)->where('transaction_type', 'expense')->sum('amount'),
            'paid' => (clone $baseQuery)->where('status', 'paid')->sum('amount'),
            'overdue' => (clone $baseQuery)->where(function ($query): void {
                $query->where('status', 'overdue')->orWhere(fn ($pending) => $pending->where('status', 'pending')->whereDate('due_date', '<', today()));
            })->sum('amount'),
        ];
        $transactions = $baseQuery
            ->paginate(30)
            ->withQueryString();

        return FinancialTransactionResource::collection($transactions)->additional(['summary' => $summary])->response();
    }

    public function store(StoreFinancialTransactionRequest $request): JsonResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validated();
        $enrollment = ! empty($data['enrollment_id']) ? Enrollment::findOrFail($data['enrollment_id']) : null;
        $unitId = $enrollment?->unit_id ?? $data['unit_id'] ?? null;
        $this->authorizeUnit($request, $unitId);

        $transaction = FinancialTransaction::create($data + [
            'student_id' => $enrollment?->student_id,
            'unit_id' => $unitId,
            'paid_at' => $data['status'] === 'paid' ? now() : null,
        ]);
        ActivityLog::record('created', $transaction, 'Financial transaction created via API.');

        return (new FinancialTransactionResource($transaction->load(['student.user:id,name', 'unit:id,name'])))->response()->setStatusCode(201);
    }

    public function update(UpdateFinancialTransactionRequest $request, FinancialTransaction $financial): FinancialTransactionResource
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $this->authorizeTransaction($request, $financial);
        abort_unless($financial->transaction_type === 'expense', 422, 'Somente lançamentos de despesas podem ser editados por esta operação.');
        $data = $request->validated();
        $data['cost_classification'] ??= $financial->cost_classification ?? 'variable';
        $data['status'] = $financial->status;
        $data['paid_at'] = $financial->paid_at;
        $financial->update($data);
        ActivityLog::record('updated', $financial, 'Financial transaction updated via API.');

        return new FinancialTransactionResource($financial->fresh()->load(['student.user:id,name', 'unit:id,name']));
    }

    public function pay(MarkFinancialTransactionPaidRequest $request, FinancialTransaction $financial): FinancialTransactionResource
    {
        $this->authorizeManagement($request);
        $this->authorizeTransaction($request, $financial);
        $data = $request->validated();
        $financial->update([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_method' => $data['payment_method'] ?? $financial->payment_method,
        ]);
        ActivityLog::record('updated', $financial, 'Payment received via API.');

        return new FinancialTransactionResource($financial->fresh()->load(['student.user:id,name', 'unit:id,name']));
    }

    public function destroy(Request $request, FinancialTransaction $financial): JsonResponse
    {
        $this->authorizeManagement($request);
        $this->authorizeTransaction($request, $financial);
        $financial->update(['status' => 'cancelled']);
        ActivityLog::record('updated', $financial, 'Financial transaction cancelled via API.');

        return response()->json(['message' => 'Lançamento cancelado.']);
    }

    public function reverse(Request $request, FinancialTransaction $financial): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::ADMIN, 403);
        abort_unless($financial->status === 'paid', 422, 'Somente pagamentos confirmados podem ser estornados.');
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $financial->update(['status' => 'pending', 'paid_at' => null, 'notes' => trim(($financial->notes ? $financial->notes.' | ' : '').'Estorno: '.($data['reason'] ?? 'Sem motivo informado'))]);
        ActivityLog::record('updated', $financial, 'Pagamento estornado pelo administrador.');

        return response()->json(['message' => 'Pagamento estornado com sucesso.']);
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::FINANCIAL], true), 403);
    }

    private function authorizeTransaction(Request $request, FinancialTransaction $financial): void
    {
        if ($request->user()->role === UserRole::STUDENT) {
            abort_unless((int) $financial->student_id === (int) $request->user()->studentProfile?->id, 403);

            return;
        }

        $this->authorizeManagement($request);
        $this->authorizeUnit($request, $financial->unit_id);
    }

    /**
     * Managers and financial staff only handle the transactions of their units; transactions without a unit belong to the administrator.
     */
    private function authorizeUnit(Request $request, ?int $unitId): void
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::ADMIN || ($unitId !== null && $this->isUnitScoped($user) && in_array((int) $unitId, $user->accessibleUnitIds(), true)), 403);
    }

    private function isUnitScoped(User $user): bool
    {
        return in_array($user->role, [UserRole::MANAGER, UserRole::FINANCIAL], true);
    }
}
