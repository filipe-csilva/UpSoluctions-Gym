<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(Request $request): View
    {
        $client = app(ApiWebClient::class);
        $payload = $client->get($request, '/teachers', $request->only(['search', 'unit_id', 'active', 'page']));
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->teacher($item));
        $meta = $payload['meta'] ?? [];
        $teachers = new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 30), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]);
        $units = collect($client->get($request, '/teachers/options')['data']['units'] ?? [])->map(static fn (array $unit): Fluent => new Fluent($unit));

        return view('teachers.index', compact('teachers', 'units'));
    }

    public function create(Request $request): View
    {
        $units = collect(app(ApiWebClient::class)->get($request, '/teachers/options')['data']['units'] ?? [])->map(static fn (array $unit): Fluent => new Fluent($unit));

        return view('teachers.create', compact('units'));
    }

    public function show(Request $request, int $teacher): View
    {
        $teacher = $this->teacher(app(ApiWebClient::class)->get($request, '/teachers/'.$teacher)['data'] ?? []);

        return view('teachers.show', compact('teacher'));
    }

    public function students(Request $request, int $teacher): View
    {
        $teacher = $this->teacher(app(ApiWebClient::class)->get($request, '/teachers/'.$teacher)['data'] ?? []);
        $students = $this->plans(app(ApiWebClient::class)->get($request, '/teachers/'.$teacher->id.'/students')['data'] ?? []);

        return view('teachers.students', compact('teacher', 'students'));
    }

    public function myStudents(Request $request): View
    {
        $students = $this->plans(app(ApiWebClient::class)->get($request, '/me/teacher-students')['data'] ?? []);

        return view('teachers.my-students', ['teacher' => new Fluent(['name' => $request->user()->name]), 'students' => $students]);
    }

    public function store(Request $request): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'POST', '/teachers', $request->except('_token'));

        return redirect()->route('teachers.index')->with('success', 'Instrutor cadastrado com sucesso.');
    }

    public function edit(Request $request, int $teacher): View
    {
        $teacher = $this->teacher(app(ApiWebClient::class)->get($request, '/teachers/'.$teacher)['data'] ?? []);
        $units = collect(app(ApiWebClient::class)->get($request, '/teachers/options')['data']['units'] ?? [])->map(static fn (array $unit): Fluent => new Fluent($unit));

        return view('teachers.edit', compact('teacher', 'units'));
    }

    public function update(Request $request, int $teacher): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'PUT', '/teachers/'.$teacher, $request->except(['_token', '_method']));

        return redirect()->route('teachers.show', $teacher)->with('success', 'Instrutor atualizado com sucesso.');
    }

    public function destroy(Request $request, int $teacher): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'DELETE', '/teachers/'.$teacher);

        return redirect()->route('teachers.index')->with('success', 'Instrutor excluído com sucesso.');
    }

    private function teacher(array $item): Fluent
    {
        $teacher = new Fluent($item);
        $teacher->birth_date = ! empty($item['birth_date']) ? Carbon::parse($item['birth_date']) : null;
        $teacher->user = new Fluent($item['user'] ?? []);
        $teacher->user->unit = isset($item['user']['unit']) ? new Fluent($item['user']['unit']) : null;

        return $teacher;
    }

    private function plans(array $items): Collection
    {
        return collect($items)->map(function (array $item): Collection {
            $student = new Fluent($item['student'] ?? []);
            $student->user = new Fluent($item['student']['user'] ?? []);
            $student->user->unit = isset($item['student']['user']['unit']) ? new Fluent($item['student']['user']['unit']) : null;
            $plan = new Fluent($item['plan'] ?? []);
            $plan->student = $student;
            $plan->start_date = ! empty($plan->start_date) ? Carbon::parse($plan->start_date) : null;
            $plan->end_date = ! empty($plan->end_date) ? Carbon::parse($plan->end_date) : null;

            return collect([$plan]);
        });
    }
}
