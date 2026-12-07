<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Requests\UpdateEnrollmentRequest;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Services\StudentAccessService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::STUDENT], true), 403);
        $items = Enrollment::query()->with(['student.user:id,name', 'plan:id,name', 'unit:id,name'])
            ->when($user->role?->value === 'student', fn ($query) => $query->where('student_id', $user->studentProfile?->id))
            ->when($user->role?->value === 'manager', fn ($query) => $query->whereIn('unit_id', $user->accessibleUnitIds()))
            ->when($request->filled('search'), fn ($query) => $query->whereHas('student.user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$request->string('search')->toString().'%')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->latest()->paginate(15)->withQueryString();

        return response()->json($items->through(fn (Enrollment $enrollment): array => $this->data($enrollment)));
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role?->value, ['admin', 'manager'], true), 403);
        $students = StudentProfile::query()->with('user')->whereHas('user', fn ($query) => $query->when($request->user()->role?->value === 'manager', fn ($scope) => $scope->whereIn('unit_id', $request->user()->accessibleUnitIds())))->get()->map(fn (StudentProfile $student): array => ['id' => $student->id, 'name' => $student->user?->name, 'active' => $student->user?->active])->values();
        $plans = Plan::query()->where('active', true)->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->availableForUnits($request->user()->accessibleUnitIds()))->orderBy('name')->get()->map(fn (Plan $plan): array => ['id' => $plan->id, 'unit_id' => $plan->unit_id, 'name' => $plan->name, 'duration_months' => $plan->duration_months, 'installments' => $plan->installments, 'price' => (float) $plan->price, 'promotional_price' => $plan->promotionalPrice(), 'promotion_type' => $plan->promotion_type, 'promotion_value' => $plan->promotion_value, 'promotion_start_date' => $plan->promotion_start_date?->toDateString(), 'promotion_end_date' => $plan->promotion_end_date?->toDateString(), 'promotion_active' => $plan->isPromotionActive()])->values();
        $units = Unit::query()->where('active', true)->when($request->user()->role?->value === 'manager', fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))->orderBy('name')->get(['id', 'name']);

        return response()->json(['data' => ['students' => $students, 'plans' => $plans, 'units' => $units]]);
    }

    public function show(Request $request, Enrollment $enrollment): JsonResponse
    {
        abort_unless($request->user()->can('view', $enrollment), 403);

        return response()->json(['data' => $this->data($enrollment->load(['student.user', 'plan', 'unit', 'financialTransactions']))]);
    }

    public function history(Request $request, StudentProfile $student): JsonResponse
    {
        abort_unless($request->user()->can('view', $student), 403);
        $items = Enrollment::query()->with(['plan', 'unit', 'financialTransactions'])->where('student_id', $student->id)->latest('start_date')->get()->map(fn (Enrollment $enrollment): array => $this->data($enrollment))->values();

        return response()->json(['data' => $items]);
    }

    public function store(StoreEnrollmentRequest $request, StudentAccessService $studentAccessService): JsonResponse
    {
        abort_unless($request->user()->can('create', Enrollment::class), 403);
        $validated = $request->validated();
        $this->ensureUnitAccess($request, (int) $validated['unit_id']);
        $student = StudentProfile::query()->with('user')->findOrFail($validated['student_id']);
        abort_unless($request->user()->can('update', $student), 403);
        $data = $this->calculated($validated, (int) $validated['unit_id']);
        $enrollment = DB::transaction(function () use ($data): Enrollment {
            $enrollment = Enrollment::create($data);
            $this->createTransactions($enrollment);

            return $enrollment;
        });
        $studentAccessService->syncStudentStatuses([(int) $enrollment->student_id]);
        ActivityLog::record('created', $enrollment, 'Matrícula criada.');

        return response()->json(['data' => $this->data($enrollment->load(['student.user', 'plan', 'unit', 'financialTransactions']))], 201);
    }

    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment, StudentAccessService $studentAccessService): JsonResponse
    {
        abort_unless($request->user()->can('update', $enrollment), 403);
        $enrollment->update($this->calculated($request->validated(), (int) $enrollment->unit_id));
        $studentAccessService->syncStudentStatuses([(int) $enrollment->student_id]);
        ActivityLog::record('updated', $enrollment, 'Matrícula atualizada.');

        return response()->json(['data' => $this->data($enrollment->fresh()->load(['student.user', 'plan', 'unit', 'financialTransactions']))]);
    }

    public function cancel(Request $request, Enrollment $enrollment, StudentAccessService $studentAccessService): JsonResponse
    {
        abort_unless($request->user()->can('delete', $enrollment), 403);
        $enrollment->update(['status' => 'cancelled']);
        $studentAccessService->syncStudentStatuses([(int) $enrollment->student_id]);
        ActivityLog::record('updated', $enrollment, 'Matrícula cancelada.');

        return response()->json(['message' => 'Matrícula cancelada com sucesso.']);
    }

    /**
     * Apply the plan price and duration, ensuring the plan is offered by the enrollment unit.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function calculated(array $data, int $unitId): array
    {
        $plan = Plan::findOrFail($data['plan_id']);
        if (! $plan->isAvailableForUnit($unitId)) {
            throw ValidationException::withMessages(['plan_id' => 'O plano selecionado não é oferecido pela unidade da matrícula.']);
        }
        $data['price'] = $plan->promotionalPrice();
        $data['end_date'] = Carbon::parse($data['start_date'])->addMonths($plan->duration_months)->subDay()->toDateString();

        return $data;
    }

    private function createTransactions(Enrollment $enrollment): void
    {
        $installments = max(1, (int) $enrollment->plan->installments);
        $remaining = round((float) $enrollment->price, 2);
        $installmentAmount = round($remaining / $installments, 2);
        for ($installment = 1; $installment <= $installments; $installment++) {
            $amount = $installment === $installments ? $remaining : $installmentAmount;
            $remaining = round($remaining - $amount, 2);
            $description = $installments > 1 ? 'Mensalidade - '.$enrollment->plan->name.' - Parcela '.$installment.'/'.$installments : 'Mensalidade - '.$enrollment->plan->name;
            $enrollment->financialTransactions()->create(['student_id' => $enrollment->student_id, 'unit_id' => $enrollment->unit_id, 'description' => $description, 'amount' => $amount, 'due_date' => $enrollment->start_date->copy()->addMonths($installment - 1), 'status' => 'pending', 'transaction_type' => 'income']);
        }
    }

    /** @return array<string, mixed> */
    private function data(Enrollment $enrollment): array
    {
        return ['id' => $enrollment->id, 'student_id' => $enrollment->student_id, 'plan_id' => $enrollment->plan_id, 'unit_id' => $enrollment->unit_id, 'start_date' => $enrollment->start_date?->toDateString(), 'end_date' => $enrollment->end_date?->toDateString(), 'price' => (float) $enrollment->price, 'status' => $enrollment->status, 'payment_day' => $enrollment->payment_day, 'notes' => $enrollment->notes, 'student' => ['id' => $enrollment->student_id, 'name' => $enrollment->student?->user?->name], 'plan' => ['id' => $enrollment->plan_id, 'name' => $enrollment->plan?->name], 'unit' => ['id' => $enrollment->unit_id, 'name' => $enrollment->unit?->name], 'financial_transactions' => $enrollment->relationLoaded('financialTransactions') ? $enrollment->financialTransactions->map(fn ($transaction): array => ['id' => $transaction->id, 'description' => $transaction->description, 'amount' => (float) $transaction->amount, 'due_date' => $transaction->due_date?->toDateString(), 'status' => $transaction->status])->values()->all() : []];
    }

    private function ensureUnitAccess(Request $request, int $unitId): void
    {
        abort_unless($request->user()->role?->value === 'admin' || in_array($unitId, $request->user()->accessibleUnitIds(), true), 403);
    }
}
