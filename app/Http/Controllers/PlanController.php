<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(Request $request): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/plans', $request->only(['search', 'active', 'unit_id', 'page']));
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->hydratePlan($item));
        $meta = $payload['meta'] ?? [];
        $plans = new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 30),
            (int) ($meta['current_page'] ?? 1),
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );

        return view('plans.index', ['plans' => $plans, ...$this->formOptions($request)]);
    }

    public function create(Request $request): View
    {
        return view('plans.create', ['plan' => new Fluent(['active' => true, 'installments' => 1]), ...$this->formOptions($request)]);
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $payload = app(ApiWebClient::class)->send($request, 'POST', '/plans', $request->validated());
        $plan = $this->hydratePlan($payload['data'] ?? []);

        return redirect()->route('plans.show', ['plan' => $plan->id])->with('success', 'Plano cadastrado com sucesso.');
    }

    public function show(Request $request, int $plan): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/plans/'.$plan);
        $plan = $this->hydratePlan($payload['data'] ?? []);

        return view('plans.show', compact('plan'));
    }

    public function edit(Request $request, int $plan): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/plans/'.$plan);
        $plan = $this->hydratePlan($payload['data'] ?? []);
        abort_unless($plan->can_manage, 403);

        return view('plans.edit', ['plan' => $plan, ...$this->formOptions($request)]);
    }

    public function update(UpdatePlanRequest $request, int $plan): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'PUT', '/plans/'.$plan, $request->validated());

        return redirect()->route('plans.show', ['plan' => $plan])->with('success', 'Plano atualizado com sucesso.');
    }

    public function destroy(Request $request, int $plan): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'DELETE', '/plans/'.$plan);

        return redirect()->route('plans.index')->with('success', 'Plano excluído com sucesso.');
    }

    /**
     * @return array{units: Collection<int, Fluent>, canShareBetweenUnits: bool}
     */
    private function formOptions(Request $request): array
    {
        $data = app(ApiWebClient::class)->get($request, '/plans/options')['data'] ?? [];

        return [
            'units' => collect($data['units'] ?? [])->map(static fn (array $unit): Fluent => new Fluent($unit)),
            'canShareBetweenUnits' => (bool) ($data['can_share_between_units'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hydratePlan(array $data): Fluent
    {
        $plan = new Fluent($data);
        $start = isset($data['promotion_start_date']) ? Carbon::parse($data['promotion_start_date']) : null;
        $end = isset($data['promotion_end_date']) ? Carbon::parse($data['promotion_end_date']) : null;
        $active = ! empty($data['promotion_type']) && $data['promotion_value'] !== null
            && ($start === null || $start->lte(today()))
            && ($end === null || $end->gte(today()));
        $price = (float) ($data['price'] ?? 0);
        $discount = ($data['promotion_type'] ?? null) === 'percentage'
            ? $price * ((float) ($data['promotion_value'] ?? 0) / 100)
            : (float) ($data['promotion_value'] ?? 0);
        $plan->promotion_start_date = $start;
        $plan->promotion_end_date = $end;
        $plan->promotion_active = $active;
        $plan->promotional_price = round(max(0, $price - $discount), 2);
        $plan->unit = isset($data['unit']) && is_array($data['unit']) ? new Fluent($data['unit']) : null;
        $plan->can_manage = (bool) ($data['can_manage'] ?? false);

        return $plan;
    }
}
