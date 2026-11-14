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

class WorkoutPlanController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function index(Request $request): View
    {
        $payload = $this->api->get($request, '/workout-plans', $request->only(['status', 'page']));

        return view('workout-plans.index', ['plans' => $this->paginator($payload)]);
    }

    public function create(Request $request): View
    {
        $data = $this->api->get($request, '/workout-plans/options')['data'] ?? [];
        $students = collect($data['students'] ?? [])->map(fn (array $student): Fluent => new Fluent(['id' => $student['id'], 'user' => new Fluent(['name' => $student['name']])]));
        $teachers = collect($data['teachers'] ?? [])->map(fn (array $teacher): Fluent => new Fluent($teacher));

        return view('workout-plans.create', compact('students', 'teachers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->api->send($request, 'POST', '/workout-plans', $request->only(['student_id', 'teacher_id', 'name', 'description', 'start_date', 'end_date', 'status']));
        $id = (int) ($response['data']['id'] ?? 0);

        return redirect()->route('workout-plans.show', ['workout_plan' => $id])->with('success', 'Ficha de treino criada com sucesso.');
    }

    public function show(Request $request, int $workout_plan): View
    {
        $payload = $this->api->get($request, '/workout-plans/'.$workout_plan);

        return view('workout-plans.show', ['plan' => $this->plan($payload['data'] ?? [])]);
    }

    public function studentHistory(Request $request, int $student): View
    {
        $studentData = $this->api->get($request, '/students/'.$student)['data'] ?? [];
        $payload = $this->api->get($request, '/students/'.$student.'/workout-plans', ['page' => $request->integer('page', 1)]);

        return view('workout-plans.student-history', ['student' => new Fluent(['id' => $student, 'user' => new Fluent(['name' => $studentData['name'] ?? 'Aluno'])]), 'plans' => $this->items($payload)]);
    }

    public function myHistory(Request $request): View
    {
        $payload = $this->api->get($request, '/workout-plans', ['page' => $request->integer('page', 1)]);
        $student = new Fluent(['user' => new Fluent(['name' => $request->user()->name])]);

        return view('workout-plans.student-history-mine', ['student' => $student, 'plans' => $this->items($payload)]);
    }

    public function destroy(Request $request, int $workout_plan): RedirectResponse
    {
        $this->api->send($request, 'POST', '/workout-plans/'.$workout_plan.'/cancel');

        return redirect()->route('workout-plans.index')->with('success', 'Ficha de treino cancelada.');
    }

    /** @param array<string, mixed> $payload */
    private function paginator(array $payload): LengthAwarePaginator
    {
        $items = $this->items($payload);
        $meta = $payload['meta'] ?? [];

        return new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 20), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]);
    }

    /** @param array<string, mixed> $payload */
    private function items(array $payload): Collection
    {
        return collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->plan($item));
    }

    /** @param array<string, mixed> $item */
    private function plan(array $item): Fluent
    {
        $plan = new class($item) extends Fluent
        {
            public function __toString(): string
            {
                return (string) $this->id;
            }
        };
        $plan->student = new Fluent(['user' => new Fluent(['name' => $item['student']['name'] ?? '-'])]);
        $plan->teacher = new Fluent(['name' => $item['teacher']['name'] ?? '-']);
        $plan->start_date = isset($item['start_date']) ? Carbon::parse($item['start_date']) : null;
        $plan->end_date = isset($item['end_date']) ? Carbon::parse($item['end_date']) : null;
        $plan->exercises = collect($item['exercises'] ?? [])->map(fn (array $exercise): Fluent => new Fluent(['exercise' => new Fluent(['name' => $exercise['exercise']['name'] ?? $exercise['name'] ?? '-']), 'sets' => $exercise['sets'] ?? null, 'repetitions' => $exercise['repetitions'] ?? null]));

        return $plan;
    }
}
