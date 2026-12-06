<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Http\Resources\Api\V1\EmployeeResource;
use App\Models\ActivityLog;
use App\Models\EmployeeProfile;
use App\Models\Unit;
use App\Models\User;
use App\Services\PasswordSetupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $items = User::query()->with(['unit', 'employeeProfile'])->whereHas('employeeProfile')->whereIn('role', [UserRole::ADMIN->value, UserRole::MANAGER->value, UserRole::FINANCIAL->value])
            ->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereIn('unit_id', $request->user()->accessibleUnitIds())->where('role', '!=', UserRole::ADMIN->value))
            ->when($request->filled('search'), fn ($query) => $query->where(fn ($scope) => $scope->where('name', 'like', '%'.$request->string('search')->toString().'%')->orWhere('email', 'like', '%'.$request->string('search')->toString().'%')))
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->orderBy('name')->paginate(30)->withQueryString();

        return EmployeeResource::collection($items->through(fn (User $employee): EmployeeProfile => $employee->employeeProfile->setRelation('user', $employee)))->response();
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);

        return response()->json(['data' => ['units' => Unit::query()->where('active', true)->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))->orderBy('name')->get(['id', 'name'])]]);
    }

    public function show(Request $request, EmployeeProfile $employee): EmployeeResource
    {
        $this->authorizeEmployee($request, $employee);

        return new EmployeeResource($employee->load(['user.unit']));
    }

    public function store(StoreEmployeeRequest $request, PasswordSetupService $passwordSetup): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        $employee = DB::transaction(function () use ($data): EmployeeProfile {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(64), 'unit_id' => $data['unit_id'], 'role' => UserRole::from($data['role']), 'active' => true]);

            return EmployeeProfile::create(['user_id' => $user->id, ...collect($data)->except(['name', 'email', 'role', 'unit_id', 'active'])->all()]);
        });
        ActivityLog::record('created', $employee, 'Funcionário cadastrado.');
        $resetLinkSent = $passwordSetup->send($employee->user);

        return (new EmployeeResource($employee->load(['user.unit'])))->additional(['reset_link_sent' => $resetLinkSent])->response()->setStatusCode(201);
    }

    public function update(UpdateEmployeeRequest $request, EmployeeProfile $employee): EmployeeResource
    {
        $this->authorizeEmployee($request, $employee);
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        DB::transaction(function () use ($employee, $data): void {
            $employee->user->update(['name' => $data['name'], 'email' => $data['email'], 'role' => UserRole::from($data['role']), 'unit_id' => $data['unit_id'], 'active' => (bool) ($data['active'] ?? false)]);
            $employee->update(collect($data)->except(['name', 'email', 'role', 'unit_id', 'active'])->all());
        });
        ActivityLog::record('updated', $employee, 'Funcionário atualizado.');

        return new EmployeeResource($employee->fresh()->load(['user.unit']));
    }

    public function destroy(Request $request, EmployeeProfile $employee): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::ADMIN, 403);
        $employee->load('user');
        $employee->user->update(['active' => false]);
        $employee->user->delete();
        ActivityLog::record('deleted', $employee, 'Funcionário excluído logicamente.');

        return response()->json(['message' => 'Funcionário excluído com sucesso.']);
    }

    private function authorizeEmployee(Request $request, EmployeeProfile $employee): void
    {
        $employee->loadMissing('user');
        $user = $request->user();

        abort_unless(
            $user->role === UserRole::ADMIN
            || ($user->role === UserRole::MANAGER
                && $employee->user?->role !== UserRole::ADMIN
                && in_array((int) $employee->user?->unit_id, $user->accessibleUnitIds(), true)),
            403,
        );
    }

    private function ensureUnitAccess(Request $request, int $unitId): void
    {
        abort_unless($request->user()->role === UserRole::ADMIN || in_array($unitId, $request->user()->accessibleUnitIds(), true), 403);
    }
}
