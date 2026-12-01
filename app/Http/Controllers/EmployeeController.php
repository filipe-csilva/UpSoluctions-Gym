<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\ApiWebClient;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function index(Request $request): View
    {
        $payload = $this->api->get($request, '/employees', $request->only(['search', 'active', 'page']));
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->employee($item));
        $meta = $payload['meta'] ?? [];

        return view('employees.index', ['employees' => new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 30), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()])]);
    }

    public function create(Request $request): View
    {
        return view('employees.create_profile', [
            'units' => $this->units($request),
            'roles' => [
                'manager' => 'Gerente',
                'financial' => 'Financeiro',
                'receptionist' => 'Recepção',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->api->send($request, 'POST', '/employees', $request->only(['name', 'email', 'role', 'unit_id', 'cpf', 'birth_date', 'phone', 'gender', 'address', 'number', 'neighborhood', 'city', 'state', 'zip_code', 'notes', 'active']));
        $resetLinkSent = (bool) ($response['reset_link_sent'] ?? false);

        return redirect()->route('employees.index')->with(
            $resetLinkSent ? 'success' : 'warning',
            $resetLinkSent
                ? 'Funcionário cadastrado. O link para configurar a senha foi enviado por e-mail.'
                : 'Funcionário cadastrado, mas não foi possível enviar o link de configuração da senha. Verifique o SMTP.',
        );
    }

    public function show(Request $request, int $employee): View|RedirectResponse
    {
        try {
            return view('employees.show', ['employee' => $this->employee($this->api->get($request, '/employees/'.$employee)['data'] ?? [])]);
        } catch (HttpResponseException) {
            return redirect()->route('employees.index')->with('error', 'Você não tem permissão para acessar este funcionário.');
        }
    }

    public function edit(Request $request, int $employee): View|RedirectResponse
    {
        try {
            return view('employees.edit_student_style', ['employee' => $this->employee($this->api->get($request, '/employees/'.$employee)['data'] ?? []), 'units' => $this->units($request)]);
        } catch (HttpResponseException) {
            return redirect()->route('employees.index')->with('error', 'Você não tem permissão para editar este funcionário.');
        }
    }

    public function update(Request $request, int $employee): RedirectResponse
    {
        try {
            $this->api->send($request, 'PUT', '/employees/'.$employee, $request->only(['name', 'email', 'role', 'unit_id', 'cpf', 'birth_date', 'phone', 'gender', 'address', 'number', 'neighborhood', 'city', 'state', 'zip_code', 'notes', 'active']));
        } catch (HttpResponseException) {
            return redirect()->route('employees.index')->with('error', 'VocÃª nÃ£o tem permissÃ£o para editar este funcionÃ¡rio.');
        }

        return redirect()->route('employees.show', ['employee' => $employee])->with('success', 'Funcionário atualizado com sucesso.');
    }

    public function destroy(Request $request, int $employee): RedirectResponse
    {
        try {
            $this->api->send($request, 'DELETE', '/employees/'.$employee);
        } catch (HttpResponseException) {
            return redirect()->route('employees.index')->with('error', 'VocÃª nÃ£o tem permissÃ£o para excluir este funcionÃ¡rio.');
        }

        return redirect()->route('employees.index')->with('success', 'Funcionário excluído com sucesso.');
    }

    /** @return list<Fluent> */
    private function units(Request $request): array
    {
        return array_map(static fn (array $unit): Fluent => new Fluent($unit), $this->api->get($request, '/employees/options')['data']['units'] ?? []);
    }

    /** @param array<string, mixed> $item */
    private function employee(array $item): Fluent
    {
        $userData = $item['user'] ?? $item;
        $employee = new class($item) extends Fluent
        {
            public function __toString(): string
            {
                return (string) $this->id;
            }
        };
        $employee->name = $userData['name'] ?? null;
        $employee->email = $userData['email'] ?? null;
        $employee->active = $userData['active'] ?? false;
        $employee->role = isset($userData['role']) ? UserRole::tryFrom($userData['role']) : null;
        $employee->unit = isset($userData['unit']) && is_array($userData['unit']) ? new Fluent($userData['unit']) : null;
        $employee->employeeProfile = isset($item['id']) ? (int) $item['id'] : null;
        $employee->user = new Fluent([...$userData, 'role' => $employee->role, 'unit' => $employee->unit]);

        return $employee;
    }
}
