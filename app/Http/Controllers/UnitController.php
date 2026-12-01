<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Services\ApiWebClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(Request $request): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/units', $request->only(['search', 'active', 'page']));
        $items = collect($payload['data'] ?? [])->map(static fn (array $item): Fluent => new Fluent($item));
        $meta = $payload['meta'] ?? [];
        $units = new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 30),
            (int) ($meta['current_page'] ?? 1),
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );

        return view('units.index', compact('units'));
    }

    public function create(): View
    {
        return view('units.create', ['unit' => new Fluent(['active' => true])]);
    }

    public function store(StoreUnitRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $payload = $request->allFiles() !== []
            ? app(ApiWebClient::class)->sendMultipart($request, 'POST', '/units', Arr::except($data, ['logo_file', 'favicon_file']), $request->allFiles())
            : app(ApiWebClient::class)->send($request, 'POST', '/units', $data);
        $id = $payload['data']['id'] ?? null;

        return redirect()->route('units.show', ['unit' => $id])->with('success', 'Unidade cadastrada com sucesso.');
    }

    public function show(Request $request, int $unit): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/units/'.$unit);
        $unit = new Fluent($payload['data'] ?? []);

        return view('units.show', compact('unit'));
    }

    public function edit(Request $request, int $unit): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/units/'.$unit);
        $unit = new Fluent($payload['data'] ?? []);

        return view('units.edit', compact('unit'));
    }

    public function update(UpdateUnitRequest $request, int $unit): RedirectResponse
    {
        $data = $request->validated();
        if ($request->allFiles() !== []) {
            app(ApiWebClient::class)->sendMultipart($request, 'POST', '/units/'.$unit, Arr::except($data, ['logo_file', 'favicon_file']), $request->allFiles());
        } else {
            app(ApiWebClient::class)->send($request, 'PUT', '/units/'.$unit, $data);
        }

        return redirect()->route('units.show', ['unit' => $unit])->with('success', 'Unidade atualizada com sucesso.');
    }

    public function destroy(Request $request, int $unit): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'DELETE', '/units/'.$unit);

        return redirect()->route('units.index')->with('success', 'Unidade excluída com sucesso.');
    }
}
