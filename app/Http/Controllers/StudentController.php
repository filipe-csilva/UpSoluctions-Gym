<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function index(Request $request): View
    {
        $client = $this->api->get($request, '/students', $request->only(['search', 'unit_id', 'active', 'page']));
        $units = collect($this->api->get($request, '/units')['data'] ?? [])->map(static fn (array $unit): Fluent => new Fluent($unit));

        return view('students.index', ['students' => $this->paginator($client), 'units' => $units]);
    }

    public function create(Request $request): View
    {
        return view('students.create', ['units' => $this->units($request)]);
    }

    public function show(Request $request, int $student): View
    {
        $payload = $this->api->get($request, '/students/'.$student);

        return view('students.show', ['student' => $this->student($payload['data'] ?? []), 'user' => null]);
    }

    public function myData(Request $request): View
    {
        try {
            $payload = $this->api->get($request, '/students/me');
            $student = $this->student($payload['data'] ?? []);
        } catch (\Throwable) {
            $student = null;
        }

        return view('students.show', ['student' => $student, 'user' => $this->user($request->user()->toArray())]);
    }

    public function edit(Request $request, int $student): View
    {
        $payload = $this->api->get($request, '/students/'.$student);

        return view('students.edit', ['student' => $this->student($payload['data'] ?? []), 'units' => $this->units($request), 'roles' => $request->user()->role === UserRole::ADMIN ? UserRole::cases() : [UserRole::STUDENT, UserRole::TEACHER]]);
    }

    public function update(Request $request, int $student): RedirectResponse
    {
        $this->api->send($request, 'PUT', '/students/'.$student, $request->only(['name', 'email', 'unit_id', 'role', 'active', 'cpf', 'birth_date', 'phone', 'gender', 'address', 'number', 'neighborhood', 'city', 'state', 'zip_code', 'emergency_contact', 'emergency_phone', 'notes']));

        return redirect()->route('students.show', ['student' => $student])->with('success', 'Aluno atualizado com sucesso.');
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->api->send($request, 'POST', '/students', $request->only(['name', 'email', 'unit_id', 'active', 'cpf', 'birth_date', 'phone', 'gender', 'address', 'number', 'neighborhood', 'city', 'state', 'zip_code', 'emergency_contact', 'emergency_phone', 'notes']));
        $message = ($response['reset_link_sent'] ?? false) ? 'Aluno cadastrado. Um e-mail foi enviado para definição da senha.' : 'Aluno cadastrado, mas não foi possível enviar o e-mail para definição da senha.';

        return redirect()->route('students.index')->with(($response['reset_link_sent'] ?? false) ? 'success' : 'warning', $message);
    }

    public function destroy(Request $request, int $student): RedirectResponse
    {
        $this->api->send($request, 'DELETE', '/students/'.$student);

        return redirect()->route('students.index')->with('success', 'Aluno excluído com sucesso.');
    }

    /** @param array<string, mixed> $payload */
    private function paginator(array $payload): LengthAwarePaginator
    {
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->student($item));
        $meta = $payload['meta'] ?? [];

        return new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 20), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]);
    }

    /** @return list<Fluent> */
    private function units(Request $request): array
    {
        return array_map(static fn (array $unit): Fluent => new Fluent($unit), $this->api->get($request, '/units')['data'] ?? []);
    }

    /** @param array<string, mixed> $item */
    private function student(array $item): Fluent
    {
        $student = new class($item) extends Fluent
        {
            public function __toString(): string
            {
                return (string) $this->id;
            }
        };
        $student->birth_date = isset($item['birth_date']) ? Carbon::parse($item['birth_date']) : null;
        $student->user = $this->user($item['user'] ?? []);

        return $student;
    }

    /** @param array<string, mixed> $item */
    private function user(array $item): Fluent
    {
        $user = new Fluent($item);
        $user->role = isset($item['role']) ? UserRole::tryFrom($item['role']) : null;
        $user->unit = isset($item['unit']) && is_array($item['unit']) ? new Fluent($item['unit']) : null;

        return $user;
    }
}
