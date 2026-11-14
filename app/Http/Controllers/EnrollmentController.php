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

class EnrollmentController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function index(Request $request): View
    {
        return view('enrollments.index', ['enrollments' => $this->paginator($this->api->get($request, '/enrollments', $request->only(['search', 'status', 'page'])))]);
    }

    public function create(Request $request): View
    {
        $data = $this->api->get($request, '/enrollments/options')['data'] ?? [];

        $students = collect($data['students'] ?? [])->map(function (array $item): Fluent {
            return new Fluent(['id' => $item['id'], 'user' => new Fluent(['name' => $item['name'], 'active' => $item['active']])]);
        });
        $plans = $this->plans($data['plans'] ?? []);
        $units = collect($data['units'] ?? [])->map(static fn (array $item): Fluent => new Fluent($item));

        return view('enrollments.create', compact('students', 'plans', 'units'));
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->api->send($request, 'POST', '/enrollments', $request->only(['student_id', 'plan_id', 'unit_id', 'start_date', 'end_date', 'price', 'status', 'payment_day', 'notes']));
        $id = (int) ($response['data']['id'] ?? 0);

        return redirect()->route('enrollments.show', ['enrollment' => $id])->with('success', 'Matrícula criada com sucesso.');
    }

    public function show(Request $request, int $enrollment): View
    {
        return view('enrollments.show', ['enrollment' => $this->enrollment($this->api->get($request, '/enrollments/'.$enrollment)['data'] ?? [])]);
    }

    public function history(Request $request, int $student): View
    {
        $studentData = $this->api->get($request, '/students/'.$student)['data'] ?? [];
        $items = $this->api->get($request, '/students/'.$student.'/enrollments')['data'] ?? [];

        return view('enrollments.history', ['student' => new Fluent(['id' => $student, 'user' => new Fluent(['name' => $studentData['user']['name'] ?? 'Aluno'])]), 'enrollments' => collect($items)->map(fn (array $item): Fluent => $this->enrollment($item))]);
    }

    public function myHistory(Request $request): View
    {
        $student = $this->api->get($request, '/students/me')['data'] ?? [];
        $items = $this->api->get($request, '/enrollments')['data'] ?? [];

        return view('enrollments.student-history', ['student' => new Fluent(['user' => new Fluent(['name' => $student['user']['name'] ?? $request->user()->name])]), 'enrollments' => collect($items)->map(fn (array $item): Fluent => $this->enrollment($item))]);
    }

    public function edit(Request $request, int $enrollment): View
    {
        $item = $this->api->get($request, '/enrollments/'.$enrollment)['data'] ?? [];
        $options = $this->api->get($request, '/enrollments/options')['data'] ?? [];

        return view('enrollments.edit', ['enrollment' => $this->enrollment($item), 'plans' => $this->plans($options['plans'] ?? [])]);
    }

    public function update(Request $request, int $enrollment): RedirectResponse
    {
        $this->api->send($request, 'PUT', '/enrollments/'.$enrollment, $request->only(['plan_id', 'start_date', 'end_date', 'price', 'status', 'payment_day', 'notes']));

        return redirect()->route('enrollments.show', ['enrollment' => $enrollment])->with('success', 'Matrícula atualizada com sucesso.');
    }

    public function destroy(Request $request, int $enrollment): RedirectResponse
    {
        $this->api->send($request, 'POST', '/enrollments/'.$enrollment.'/cancel');

        return redirect()->route('enrollments.index')->with('success', 'Matrícula cancelada com sucesso.');
    }

    /** @param array<string, mixed> $payload */
    private function paginator(array $payload): LengthAwarePaginator
    {
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->enrollment($item));
        $meta = $payload['meta'] ?? [];

        return new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 15), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]);
    }

    /** @param list<array<string, mixed>> $items */
    private function plans(array $items): Collection
    {
        return collect($items)->map(function (array $item): Fluent {
            $plan = new class($item) extends Fluent
            {
                public function isPromotionActive(?Carbon $date = null): bool
                {
                    $date ??= today();

                    return ($this->promotion_type ?? null) !== null && ($this->promotion_start_date === null || Carbon::parse($this->promotion_start_date)->lte($date)) && ($this->promotion_end_date === null || Carbon::parse($this->promotion_end_date)->gte($date));
                }

                public function promotionalPrice(?Carbon $date = null): float
                {
                    $price = (float) ($this->price ?? 0);
                    if (! $this->isPromotionActive($date)) {
                        return $price;
                    }

                    return round(max(0, $price - (($this->promotion_type ?? '') === 'percentage' ? $price * ((float) $this->promotion_value / 100) : (float) $this->promotion_value)), 2);
                }
            };
            $plan->promotion_start_date = $item['promotion_start_date'] ?? null;
            $plan->promotion_end_date = $item['promotion_end_date'] ?? null;

            return $plan;
        });
    }

    /** @param array<string, mixed> $item */
    private function enrollment(array $item): Fluent
    {
        $enrollment = new class($item) extends Fluent
        {
            public function __toString(): string
            {
                return (string) $this->id;
            }
        };
        $enrollment->start_date = isset($item['start_date']) ? Carbon::parse($item['start_date']) : null;
        $enrollment->end_date = isset($item['end_date']) ? Carbon::parse($item['end_date']) : null;
        $enrollment->student = new Fluent(['user' => new Fluent(['name' => $item['student']['name'] ?? '-'])]);
        $enrollment->plan = new Fluent(['id' => $item['plan']['id'] ?? $item['plan_id'] ?? null, 'name' => $item['plan']['name'] ?? '-']);
        $enrollment->unit = new Fluent(['name' => $item['unit']['name'] ?? '-']);
        $enrollment->financialTransactions = collect($item['financial_transactions'] ?? [])->map(fn (array $transaction): Fluent => new Fluent([...$transaction, 'due_date' => Carbon::parse($transaction['due_date'])]));

        return $enrollment;
    }
}
