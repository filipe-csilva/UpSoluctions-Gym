<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\ActivityLog;
use App\Models\EmployeeProfile;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\PasswordSetupNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = User::query()->with(['unit', 'employeeProfile'])->whereHas('employeeProfile')->whereIn('role', [UserRole::ADMIN->value, UserRole::MANAGER->value, UserRole::FINANCIAL->value])
            ->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereIn('unit_id', $request->user()->accessibleUnitIds())->where('role', '!=', UserRole::ADMIN->value))
            ->when($request->filled('search'), fn ($query) => $query->where(fn ($scope) => $scope->where('name', 'like', '%'.$request->string('search')->toString().'%')->orWhere('email', 'like', '%'.$request->string('search')->toString().'%')))
            ->when($request->filled('active'), fn ($query) => $query->where('active', $request->boolean('active')))
            ->orderBy('name')->paginate(30)->withQueryString();

        return response()->json($items->through(fn (User $employee): array => $this->data($employee->employeeProfile?->load('user'))));
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);

        return response()->json(['data' => ['units' => Unit::query()->where('active', true)->when($request->user()->role === UserRole::MANAGER, fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))->orderBy('name')->get(['id', 'name'])]]);
    }

    public function show(Request $request, EmployeeProfile $employee): JsonResponse
    {
        $this->authorizeEmployee($request, $employee);

        return response()->json(['data' => $this->data($employee->load(['user.unit']))]);
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        $employee = DB::transaction(function () use ($data): EmployeeProfile {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Str::random(64), 'unit_id' => $data['unit_id'], 'role' => UserRole::from($data['role']), 'active' => true]);

            return EmployeeProfile::create(['user_id' => $user->id, ...collect($data)->except(['name', 'email', 'role', 'unit_id', 'active'])->all()]);
        });
        ActivityLog::record('created', $employee, 'Funcionário cadastrado.');
        $resetLinkSent = false;
        try {
            $employee->load('user');
            $token = Password::broker()->createToken($employee->user);
            $employee->user->notify(new PasswordSetupNotification($token));
            $resetLinkSent = true;
        } catch (Throwable $exception) {
            report($exception);
        }

        return response()->json(['data' => $this->data($employee->load(['user.unit'])), 'reset_link_sent' => $resetLinkSent], 201);
    }

    public function update(UpdateEmployeeRequest $request, EmployeeProfile $employee): JsonResponse
    {
        $this->authorizeEmployee($request, $employee);
        $data = $request->validated();
        $this->ensureUnitAccess($request, (int) $data['unit_id']);
        DB::transaction(function () use ($employee, $data): void {
            $employee->user->update(['name' => $data['name'], 'email' => $data['email'], 'role' => UserRole::from($data['role']), 'unit_id' => $data['unit_id'], 'active' => (bool) ($data['active'] ?? false)]);
            $employee->update(collect($data)->except(['name', 'email', 'role', 'unit_id', 'active'])->all());
        });
        ActivityLog::record('updated', $employee, 'Funcionário atualizado.');

        return response()->json(['data' => $this->data($employee->fresh()->load(['user.unit']))]);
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

    /** @return array<string, mixed> */
    private function data(?EmployeeProfile $employee): array
    {
        return ['id' => $employee?->id, 'cpf' => $employee?->cpf, 'birth_date' => $employee?->birth_date?->toDateString(), 'phone' => $employee?->phone, 'gender' => $employee?->gender, 'address' => $employee?->address, 'number' => $employee?->number, 'neighborhood' => $employee?->neighborhood, 'city' => $employee?->city, 'state' => $employee?->state, 'zip_code' => $employee?->zip_code, 'notes' => $employee?->notes, 'user' => ['id' => $employee?->user?->id, 'name' => $employee?->user?->name, 'email' => $employee?->user?->email, 'role' => $employee?->user?->role?->value, 'active' => $employee?->user?->active, 'unit_id' => $employee?->user?->unit_id, 'unit' => $employee?->user?->unit ? ['id' => $employee->user->unit->id, 'name' => $employee->user->unit->name] : null]];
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
