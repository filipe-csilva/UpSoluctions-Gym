<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\ActivityLog;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);
        $users = User::query()->with('unit')->when($request->filled('search'), fn ($query) => $query->where(fn ($scope) => $scope->where('name', 'like', '%'.$request->string('search')->toString().'%')->orWhere('email', 'like', '%'.$request->string('search')->toString().'%')))->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')->toString()))->latest()->paginate(20)->withQueryString();

        return UserResource::collection($users)->response();
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::ADMIN, UserRole::MANAGER], true), 403);

        return response()->json(['data' => ['units' => Unit::query()->where('active', true)->orderBy('name')->get(['id', 'name']), 'roles' => UserRole::cases()]]);
    }

    public function show(Request $request, User $user): UserResource
    {
        Gate::forUser($request->user())->authorize('view', $user);

        return new UserResource($user->load('unit'));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::create([...collect($data)->except('password_confirmation')->all(), 'password' => Hash::make($data['password']), 'role' => UserRole::from($data['role']), 'active' => (bool) ($data['active'] ?? true)]);
        ActivityLog::record('created', $user, 'Usuário cadastrado pelo administrador.');

        return (new UserResource($user->load('unit')))->response()->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = $request->validated();
        $attributes = collect($data)->except(['password', 'password_confirmation'])->all();
        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make($data['password']);
        }
        $attributes['role'] = UserRole::from($data['role']);
        $attributes['active'] = (bool) ($data['active'] ?? false);
        $user->update($attributes);
        ActivityLog::record('updated', $user, 'Usuário atualizado pelo administrador.');

        return new UserResource($user->fresh()->load('unit'));
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()->role === UserRole::ADMIN, 403);
        abort_unless(! $request->user()->is($user), 403, 'O administrador atual não pode excluir o próprio usuário.');
        $user->update(['active' => false]);
        $user->delete();
        ActivityLog::record('deleted', $user, 'Usuário excluído logicamente.');

        return response()->json(['message' => 'Usuário excluído com sucesso.']);
    }
}
