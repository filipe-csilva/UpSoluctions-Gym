<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class ExerciseController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function index(Request $request): View
    {
        $payload = $this->api->get($request, '/exercises', $request->only(['search', 'active', 'page']));
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->exercise($item));
        $meta = $payload['meta'] ?? [];

        return view('exercises.index', ['exercises' => new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 30), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()])]);
    }

    public function create(): View
    {
        return view('exercises.create', ['exercise' => new Fluent(['active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->api->sendMultipart($request, 'POST', '/exercises', $request->except(['_token', '_method', 'image_file']), $request->allFiles());
        $id = (int) ($response['data']['id'] ?? 0);

        return redirect()->route('exercises.show', ['exercise' => $id])->with('success', 'Exercício cadastrado com sucesso.');
    }

    public function show(Request $request, int $exercise): View
    {
        $payload = $this->api->get($request, '/exercises/'.$exercise);

        return view('exercises.show', ['exercise' => $this->exercise($payload['data'] ?? [])]);
    }

    public function edit(Request $request, int $exercise): View
    {
        $payload = $this->api->get($request, '/exercises/'.$exercise);

        return view('exercises.edit', ['exercise' => $this->exercise($payload['data'] ?? [])]);
    }

    public function update(Request $request, int $exercise): RedirectResponse
    {
        $this->api->sendMultipart($request, 'POST', '/exercises/'.$exercise, $request->except(['_token', '_method', 'image_file']), $request->allFiles());

        return redirect()->route('exercises.show', ['exercise' => $exercise])->with('success', 'Exercício atualizado com sucesso.');
    }

    public function destroy(Request $request, int $exercise): RedirectResponse
    {
        $this->api->send($request, 'DELETE', '/exercises/'.$exercise);

        return redirect()->route('exercises.index')->with('success', 'Exercício inativado com sucesso.');
    }

    /** @param array<string, mixed> $item */
    private function exercise(array $item): Fluent
    {
        return new class($item) extends Fluent
        {
            public function __toString(): string
            {
                return (string) $this->id;
            }
        };
    }
}
