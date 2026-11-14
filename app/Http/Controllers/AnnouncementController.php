<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function index(Request $request): View
    {
        $payload = $this->api->get($request, '/announcements', $request->only(['search', 'active', 'page']));
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->announcement($item));
        $meta = $payload['meta'] ?? [];
        $announcements = new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 20), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]);

        return view('announcements.index', compact('announcements'));
    }

    public function create(Request $request): View
    {
        abort_unless(in_array($request->user()->role?->value, ['admin', 'manager'], true), 404);

        return view('announcements.create', ['announcement' => new Fluent(['active' => true]), 'units' => $this->units($request)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $response = $this->api->send($request, 'POST', '/announcements', $request->only(['unit_id', 'title', 'message', 'target_role', 'start_at', 'end_at', 'active']));
        $id = (int) ($response['data']['id'] ?? 0);

        return redirect()->route('announcements.show', ['announcement' => $id])->with('success', 'Comunicado criado com sucesso.');
    }

    public function show(Request $request, int $announcement): View
    {
        $this->api->send($request, 'POST', '/announcements/'.$announcement.'/read');
        $payload = $this->api->get($request, '/announcements/'.$announcement);

        return view('announcements.show', ['announcement' => $this->announcement($payload['data'] ?? [])]);
    }

    public function edit(Request $request, int $announcement): View
    {
        abort_unless(in_array($request->user()->role?->value, ['admin', 'manager'], true), 404);
        $payload = $this->api->get($request, '/announcements/'.$announcement);

        return view('announcements.edit', ['announcement' => $this->announcement($payload['data'] ?? []), 'units' => $this->units($request)]);
    }

    public function update(Request $request, int $announcement): RedirectResponse
    {
        $this->api->send($request, 'PUT', '/announcements/'.$announcement, $request->only(['unit_id', 'title', 'message', 'target_role', 'start_at', 'end_at', 'active']));

        return redirect()->route('announcements.show', ['announcement' => $announcement])->with('success', 'Comunicado atualizado com sucesso.');
    }

    public function destroy(Request $request, int $announcement): RedirectResponse
    {
        $this->api->send($request, 'DELETE', '/announcements/'.$announcement);

        return redirect()->route('announcements.index')->with('success', 'Comunicado excluído com sucesso.');
    }

    private function units(Request $request): array
    {
        return array_map(static fn (array $unit): Fluent => new Fluent($unit), $this->api->get($request, '/announcements/options')['data']['units'] ?? []);
    }

    /** @param array<string, mixed> $item */
    private function announcement(array $item): Fluent
    {
        $announcement = new class($item) extends Fluent
        {
            public function __toString(): string
            {
                return (string) $this->id;
            }
        };
        $announcement->unit = isset($item['unit']) && is_array($item['unit']) ? new Fluent($item['unit']) : null;
        $announcement->start_at = isset($item['start_at']) && $item['start_at'] !== null ? Carbon::parse($item['start_at']) : null;
        $announcement->end_at = isset($item['end_at']) && $item['end_at'] !== null ? Carbon::parse($item['end_at']) : null;
        $announcement->created_at = isset($item['created_at']) && $item['created_at'] !== null ? Carbon::parse($item['created_at']) : null;
        $announcement->reads = collect($item['reads'] ?? [])->map(fn (array $read): Fluent => new Fluent(['read_at' => Carbon::parse($read['read_at'])]));

        return $announcement;
    }
}
