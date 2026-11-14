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

class PhysicalAssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $client = app(ApiWebClient::class);
        $payload = $client->get($request, '/assessments', $request->only(['student_id', 'page']));
        $assessments = new LengthAwarePaginator($this->assessments($payload['data'] ?? []), (int) ($payload['meta']['total'] ?? 0), (int) ($payload['meta']['per_page'] ?? 15), (int) ($payload['meta']['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]);
        $students = collect($client->get($request, '/assessments/options')['data']['students'] ?? [])->map(static fn (array $student): Fluent => new Fluent(['id' => $student['id'], 'user' => new Fluent(['name' => $student['name']])]));

        return view('assessments.index', compact('assessments', 'students'));
    }

    public function create(Request $request): View
    {
        $options = app(ApiWebClient::class)->get($request, '/assessments/options')['data'] ?? [];
        $students = collect($options['students'] ?? [])->map(static fn (array $student): Fluent => new Fluent(['id' => $student['id'], 'user' => new Fluent(['name' => $student['name']])]));
        $teachers = collect($options['teachers'] ?? [])->map(static fn (array $teacher): Fluent => new Fluent($teacher));

        return view('assessments.create', compact('students', 'teachers'));
    }

    public function store(Request $request): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'POST', '/assessments', $request->except('_token'));

        return redirect()->route('assessments.index')->with('success', 'Avaliação física registrada com sucesso.');
    }

    public function history(Request $request, int $student): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/students/'.$student.'/assessments');
        $studentData = new Fluent($payload['student'] ?? []);
        $studentData->user = new Fluent($payload['student']['user'] ?? []);
        $assessments = $this->assessments($payload['data'] ?? []);

        return view('assessments.history', ['student' => $studentData, 'assessments' => $assessments]);
    }

    public function comparison(Request $request, int $student): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/students/'.$student.'/assessments/comparison');
        $studentData = new Fluent($payload['student'] ?? []);
        $studentData->user = new Fluent($payload['student']['user'] ?? []);

        return view('assessments.comparison', ['student' => $studentData, 'assessments' => $this->assessments($payload['data'] ?? [])]);
    }

    public function myHistory(Request $request): View
    {
        $student = $request->user()->studentProfile?->id;
        abort_unless($student, 403);

        return $this->history($request, (int) $student);
    }

    private function assessments(array $items): ?Collection
    {
        return collect($items)->map(function (array $item): Fluent {
            $assessment = new Fluent($item);
            $assessment->assessment_date = ! empty($item['assessment_date']) ? Carbon::parse($item['assessment_date']) : null;
            $assessment->student = new Fluent($item['student'] ?? []);
            $assessment->student->user = new Fluent($item['student']['user'] ?? []);
            $assessment->teacher = isset($item['teacher']) ? new Fluent($item['teacher']) : null;

            return $assessment;
        });
    }
}
