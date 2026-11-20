<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\ApiWebClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function index(Request $request): View
    {
        $payload = $this->api->get($request, '/users', $request->only(['search', 'role', 'page']));
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->user($item));
        $meta = $payload['meta'] ?? [];

        return view('users.index', ['users' => new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 20), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()])]);
    }

    public function create(Request $request): View
    {
        return view('users.create', ['units' => $this->units($request), 'roles' => $this->roles($request)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->api->send($request, 'POST', '/users', $request->only(['name', 'email', 'role', 'unit_id', 'password', 'password_confirmation', 'active']));

        return redirect()->route('users.index')->with('success', 'Usuário cadastrado com sucesso.');
    }

    public function show(Request $request, int $user): View
    {
        Gate::forUser($request->user())->authorize('view', User::findOrFail($user));

        return view('users.show', ['user' => $this->user($this->api->get($request, '/users/'.$user)['data'] ?? [])]);
    }

    public function edit(Request $request, int $user): View
    {
        Gate::forUser($request->user())->authorize('update', User::findOrFail($user));

        return view('users.edit', ['user' => $this->user($this->api->get($request, '/users/'.$user)['data'] ?? []), 'units' => $this->units($request), 'roles' => $this->roles($request)]);
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('update', User::findOrFail($user));

        $this->api->send($request, 'PUT', '/users/'.$user, $request->only(['name', 'email', 'role', 'unit_id', 'password', 'password_confirmation', 'active']));

        return redirect()->route('users.show', ['user' => $user])->with('success', 'Usuário atualizado com sucesso.');
    }

    public function destroy(Request $request, int $user): RedirectResponse
    {
        $this->api->send($request, 'DELETE', '/users/'.$user);

        return redirect()->route('users.index')->with('success', 'Usuário excluído com sucesso.');
    }

    /** @return list<Fluent> */
    private function units(Request $request): array
    {
        return array_map(static fn (array $unit): Fluent => new Fluent($unit), $this->api->get($request, '/units')['data'] ?? []);
    }

    /** @return list<UserRole> */
    private function roles(Request $request): array
    {
        return array_values(array_filter(
            UserRole::cases(),
            static fn (UserRole $role): bool => $request->user()->role !== UserRole::MANAGER || $role !== UserRole::ADMIN,
        ));
    }

    /** @param array<string, mixed> $item */
    private function user(array $item): Fluent
    {
        $user = new class($item) extends Fluent
        {
            public function __toString(): string
            {
                return (string) $this->id;
            }
        };
        $user->role = isset($item['role']) ? UserRole::tryFrom($item['role']) : null;
        $user->unit = isset($item['unit']) && is_array($item['unit']) ? new Fluent($item['unit']) : null;

        return $user;
    }
}
