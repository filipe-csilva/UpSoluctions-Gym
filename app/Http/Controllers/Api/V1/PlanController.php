<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Http\Resources\Api\V1\PlanResource;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeManagement($request);

        $plans = Plan::query()
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search')->toString().'%'))
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return PlanResource::collection($plans)->response();
    }

    public function show(Request $request, Plan $plan): PlanResource
    {
        $this->authorizeManagement($request);

        return new PlanResource($plan);
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        $this->authorizeManagement($request);
        $plan = Plan::create($request->validated());

        return (new PlanResource($plan))->response()->setStatusCode(201);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): PlanResource
    {
        $this->authorizeManagement($request);
        $plan->update($request->validated());

        return new PlanResource($plan->fresh());
    }

    public function destroy(Request $request, Plan $plan): JsonResponse
    {
        $this->authorizeManagement($request);
        abort_if($plan->enrollments()->exists(), 422, 'Plano vinculado a matrículas não pode ser excluído.');
        $plan->delete();

        return response()->json(['message' => 'Plano excluído.']);
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
    }
}
