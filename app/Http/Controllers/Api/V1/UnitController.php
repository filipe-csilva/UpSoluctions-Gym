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
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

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
        $data = $request->validated();
        $files = Arr::only($data, ['logo_file', 'favicon_file']);
        $unit = Unit::create(Arr::except($data, array_keys($files)));
        if ($request->user()->role === UserRole::MANAGER) {
            $unit->managers()->syncWithoutDetaching([$request->user()->id]);
        }
        $this->storeBranding($unit, $files);

        return (new UnitResource($unit->fresh()->loadCount('users')))->response()->setStatusCode(201);
    }

    public function update(UpdateUnitRequest $request, Unit $unit): UnitResource
    {
        $this->authorizeWrite($request, $unit);
        $data = $request->validated();
        $files = Arr::only($data, ['logo_file', 'favicon_file']);
        $unit->update(Arr::except($data, array_keys($files)));
        $this->storeBranding($unit, $files);

        return new UnitResource($unit->fresh()->loadCount('users'));
    }

    public function destroy(Request $request, Unit $unit): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::ADMIN, 403);
        abort_if($unit->users()->exists() || $unit->managers()->exists(), 422, 'Unidade vinculada a usuários ou managers não pode ser excluída.');
        $unit->delete();

        return response()->json(['message' => 'Unidade excluída.']);
    }

    private function authorizeRead(Request $request): void
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER, UserRole::STUDENT], true), 403);
    }

    private function authorizeWrite(Request $request, ?Unit $unit = null): void
    {
        $user = $request->user();

        abort_unless(
            $user->role === UserRole::ADMIN
            || ($user->role === UserRole::MANAGER && ($unit === null || in_array((int) $unit->id, $user->accessibleUnitIds(), true))),
            403,
        );
    }

    /**
     * @param  array<string, mixed>  $files
     */
    private function storeBranding(Unit $unit, array $files): void
    {
        foreach (['logo_file' => 'logo_path', 'favicon_file' => 'favicon_path'] as $upload => $column) {
            if (! isset($files[$upload])) {
                continue;
            }

            if (filled($unit->{$column})) {
                Storage::disk('public')->delete($unit->{$column});
            }

            $unit->update([$column => $files[$upload]->store('units/'.$unit->id, 'public')]);
        }
    }
}
