<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function index(Request $request): View
    {
        return view('attendances.index', ['attendances' => $this->paginator($this->api->get($request, '/attendances', $request->only(['date', 'search', 'page'])))]);
    }

    public function studentHistory(Request $request, int $student): View
    {
        $studentData = $this->api->get($request, '/students/'.$student)['data'] ?? [];
        $payload = $this->api->get($request, '/students/'.$student.'/attendances', $request->only(['from', 'to', 'page']));

        return view('attendances.student-history', ['student' => new Fluent(['id' => $student, 'user' => new Fluent(['name' => $studentData['user']['name'] ?? 'Aluno'])]), 'attendances' => $this->paginator($payload)]);
    }

    public function myHistory(Request $request): View
    {
        $student = $this->api->get($request, '/students/me')['data'] ?? [];
        $studentId = (int) ($student['id'] ?? 0);
        $payload = $this->api->get($request, '/students/'.$studentId.'/attendances', $request->only(['from', 'to', 'page']));

        return view('attendances.student-history-mine', ['student' => new Fluent(['user' => new Fluent(['name' => $student['user']['name'] ?? $request->user()->name])]), 'attendances' => $this->paginator($payload)]);
    }

    public function create(Request $request): View
    {
        $data = $this->api->get($request, '/attendances/options')['data'] ?? [];
        $students = collect($data['students'] ?? [])->map(function (array $student): Fluent {
            return new Fluent([
                'id' => $student['id'],
                'user' => new Fluent(['name' => $student['name']]),
            ]);
        });
        $units = collect($data['units'] ?? [])->map(static fn (array $unit): Fluent => new Fluent($unit));

        return view('attendances.create', compact('students', 'units'));
    }

    public function studentCreate(Request $request): View
    {
        $units = collect($this->api->get($request, '/attendances/options')['data']['units'] ?? [])->map(static fn (array $unit): Fluent => new Fluent($unit));

        return view('attendances.student-create', compact('units'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->api->send($request, 'POST', '/attendances', $request->only(['student_id', 'unit_id', 'date', 'entry_time', 'exit_time', 'type', 'notes']));

        return redirect()->route('attendances.index')->with('success', 'Presença registrada com sucesso.');
    }

    public function studentStore(Request $request): RedirectResponse
    {
        try {
            $this->api->send($request, 'POST', '/attendances/student', $request->only(['unit_id']));
        } catch (HttpResponseException $exception) {
            if ($exception->getResponse()->getStatusCode() === 409) {
                return redirect()->route('panel')->with('warning', 'Você já possui uma presença aberta hoje.');
            }

            throw $exception;
        }

        return redirect()->route('panel')->with('success', 'Presença registrada com sucesso. Bom treino!');
    }

    /** @param array<string, mixed> $payload */
    private function paginator(array $payload): LengthAwarePaginator
    {
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->attendance($item));
        $meta = $payload['meta'] ?? [];

        return new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 20), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]);
    }

    /** @param array<string, mixed> $item */
    private function attendance(array $item): Fluent
    {
        $attendance = new Fluent($item);
        $attendance->date = isset($item['date']) ? Carbon::parse($item['date']) : null;
        $attendance->student = new Fluent(['user' => new Fluent(['name' => $item['student']['name'] ?? '-'])]);
        $attendance->unit = new Fluent(['name' => $item['unit']['name'] ?? '-']);

        return $attendance;
    }
}
