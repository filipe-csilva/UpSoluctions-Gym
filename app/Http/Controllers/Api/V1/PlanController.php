<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Http\Resources\Api\V1\PlanResource;
use App\Models\Plan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('viewAny', Plan::class), 403);

        $plans = Plan::query()
            ->with('unit')
            ->when($user->role === UserRole::MANAGER, fn ($query) => $query->availableForUnits($user->accessibleUnitIds()))
            ->when($request->filled('unit_id'), fn ($query) => $query->availableForUnits([$request->integer('unit_id')]))
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search')->toString().'%'))
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return PlanResource::collection($plans)->response();
    }

    public function options(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('create', Plan::class), 403);
        $units = Unit::query()
            ->where('active', true)
            ->when($user->role === UserRole::MANAGER, fn ($query) => $query->whereIn('id', $user->accessibleUnitIds()))
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => ['units' => $units, 'can_share_between_units' => $user->can('assignUnit', [Plan::class, null])]]);
    }

    public function show(Request $request, Plan $plan): PlanResource
    {
        abort_unless($request->user()->can('view', $plan), 404);

        return new PlanResource($plan->load('unit'));
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('create', Plan::class), 403);
        $data = $request->validated();
        $this->ensureCanAssignUnit($request->user(), isset($data['unit_id']) ? (int) $data['unit_id'] : null);
        $plan = Plan::create($data);

        return (new PlanResource($plan->load('unit')))->response()->setStatusCode(201);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): PlanResource
    {
        abort_unless($request->user()->can('update', $plan), 403);
        $data = $request->validated();
        if (array_key_exists('unit_id', $data)) {
            $this->ensureCanAssignUnit($request->user(), isset($data['unit_id']) ? (int) $data['unit_id'] : null);
        }
        $plan->update($data);

        return new PlanResource($plan->fresh()->load('unit'));
    }

    public function destroy(Request $request, Plan $plan): JsonResponse
    {
        abort_unless($request->user()->can('delete', $plan), 403);
        abort_if($plan->enrollments()->exists(), 422, 'Plano vinculado a matrículas não pode ser excluído.');
        $plan->delete();

        return response()->json(['message' => 'Plano excluído.']);
    }

    private function ensureCanAssignUnit(User $user, ?int $unitId): void
    {
        if ($unitId === null && $user->role === UserRole::MANAGER) {
            throw ValidationException::withMessages(['unit_id' => 'Selecione a unidade do plano.']);
        }

        abort_unless($user->can('assignUnit', [Plan::class, $unitId]), 403);
    }
}
