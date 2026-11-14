<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Http\Resources\Api\V1\UnitResource;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeRead($request);
        $units = Unit::query()->withCount('users')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(fn ($scope) => $scope->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%')->orWhere('city', 'like', '%'.$search.'%'));
            })
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))
            ->when($request->user()->role === UserRole::STUDENT, fn ($query) => $query->whereKey($request->user()->unit_id))
            ->orderBy('name')->paginate(30)->withQueryString();

        return UnitResource::collection($units)->response();
    }

    public function show(Request $request, Unit $unit): UnitResource
    {
        $this->authorizeRead($request);
        abort_unless(
            $request->user()->role === UserRole::ADMIN
            || ($request->user()->role === UserRole::MANAGER && in_array($unit->id, $request->user()->accessibleUnitIds(), true))
            || (in_array($request->user()->role, [UserRole::TEACHER, UserRole::STUDENT], true) && (int) $request->user()->unit_id === (int) $unit->id),
            403,
        );

        return new UnitResource($unit->loadCount('users'));
    }

    public function store(StoreUnitRequest $request): JsonResponse
    {
        $this->authorizeWrite($request);

        return (new UnitResource(Unit::create($request->validated())))->response()->setStatusCode(201);
    }

    public function update(UpdateUnitRequest $request, Unit $unit): UnitResource
    {
        $this->authorizeWrite($request);
        $unit->update($request->validated());

        return new UnitResource($unit->fresh()->loadCount('users'));
    }

    public function destroy(Request $request, Unit $unit): JsonResponse
    {
        $this->authorizeWrite($request);
        abort_if($unit->users()->exists() || $unit->managers()->exists(), 422, 'Unidade vinculada a usuários ou managers não pode ser excluída.');
        $unit->delete();

        return response()->json(['message' => 'Unidade excluída.']);
    }

    private function authorizeRead(Request $request): void
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER, UserRole::STUDENT], true), 403);
    }

    private function authorizeWrite(Request $request): void
    {
        abort_unless($request->user()->role === UserRole::ADMIN, 403);
    }
}
