<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class FinancialTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->filled('from') ? Carbon::parse($request->string('from')->toString())->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->string('to')->toString())->endOfDay() : now()->endOfMonth();
        $payload = app(ApiWebClient::class)->get($request, '/financial-transactions', ['search' => $request->string('search')->toString(), 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'type' => $request->string('transaction_type')->toString(), 'status' => $request->string('status')->toString(), 'page' => $request->integer('page', 1)]);

        return view('financial.index', ['transactions' => $this->paginator($payload), 'summary' => $payload['summary'] ?? [], 'from' => $from, 'to' => $to]);
    }

    public function cashFlow(Request $request): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/financial-transactions/cash-flow', $request->only(['from', 'to']));
        $from = Carbon::parse($payload['from'] ?? today()->toDateString())->startOfDay();
        $to = Carbon::parse($payload['to'] ?? today()->toDateString())->endOfDay();
        $dailySummary = collect($payload['daily_summary'] ?? [])->map(fn (array $day): array => [...$day, 'date' => Carbon::parse($day['date'])])->all();

        return view('financial.cash-flow', ['movements' => collect($payload['movements'] ?? [])->map(fn (array $item): Fluent => $this->transaction($item)), 'summary' => $payload['summary'] ?? [], 'dailySummary' => $dailySummary, 'from' => $from, 'to' => $to]);
    }

    public function studentIndex(Request $request): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/financial-transactions', ['page' => $request->integer('page', 1)]);
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->transaction($item));
        $summary = ['total' => $items->sum('amount'), 'paid' => $items->where('status', 'paid')->sum('amount'), 'pending' => $items->where('status', 'pending')->sum('amount'), 'overdue' => $items->filter(fn (Fluent $item): bool => $item->status === 'overdue' || ($item->status === 'pending' && $item->due_date?->isPast()))->sum('amount')];

        return view('financial.student-index', ['transactions' => new LengthAwarePaginator($items, (int) ($payload['meta']['total'] ?? $items->count()), (int) ($payload['meta']['per_page'] ?? 15), (int) ($payload['meta']['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]), 'summary' => $summary]);
    }

    public function studentShow(Request $request, int $financial): View
    {
        return view('financial.student-show', ['transaction' => $this->transaction(app(ApiWebClient::class)->get($request, '/financial-transactions/'.$financial)['data'] ?? [])]);
    }

    public function create(Request $request): View
    {
        $options = app(ApiWebClient::class)->get($request, '/financial-transactions/options')['data'] ?? [];
        $enrollments = collect($options['enrollments'] ?? [])->map(fn (array $item): Fluent => new Fluent(['id' => $item['id'], 'student' => new Fluent(['user' => new Fluent(['name' => $item['student']])]), 'plan' => new Fluent(['name' => $item['plan']]), 'unit_id' => $item['unit_id']]));
        $units = collect($options['units'] ?? [])->map(static fn (array $unit): Fluent => new Fluent($unit));

        return view('financial.create', compact('enrollments', 'units'));
    }

    public function store(Request $request): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'POST', '/financial-transactions', $request->except('_token'));

        return redirect()->route('financial.index')->with('success', 'Lançamento financeiro criado com sucesso.');
    }

    public function show(Request $request, int $financial): View
    {
        return view('financial.show', ['transaction' => $this->transaction(app(ApiWebClient::class)->get($request, '/financial-transactions/'.$financial)['data'] ?? [])]);
    }

    public function audit(Request $request, int $financial): View
    {
        $client = app(ApiWebClient::class);
        $transaction = $this->transaction($client->get($request, '/financial-transactions/'.$financial)['data'] ?? []);
        $audits = collect($client->get($request, '/financial-transactions/'.$financial.'/audit')['data'] ?? [])->map(fn (array $item): Fluent => new Fluent([...$item, 'user' => new Fluent(['name' => $item['user'] ?? '-']), 'created_at' => ! empty($item['created_at']) ? Carbon::parse($item['created_at']) : null]));

        return view('financial.audit', compact('transaction', 'audits'));
    }

    public function receive(Request $request, int $financial): View
    {
        return view('financial.receive', ['transaction' => $this->transaction(app(ApiWebClient::class)->get($request, '/financial-transactions/'.$financial)['data'] ?? [])]);
    }

    public function receipt(Request $request, int $financial): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/financial-transactions/'.$financial.'/receipt');

        return view('financial.receipt', ['transaction' => $this->transaction($payload['data'] ?? []), 'format' => $request->string('format', 'a4')->toString(), 'projectName' => $payload['project_name'] ?? 'GymControl', 'companyName' => $payload['settings']['company_name'] ?? 'GymControl', 'companyDocument' => $payload['settings']['company_document'] ?? '', 'companyPhone' => $payload['settings']['company_phone'] ?? '']);
    }

    public function edit(Request $request, int $financial): View
    {
        return view('financial.edit', ['transaction' => $this->transaction(app(ApiWebClient::class)->get($request, '/financial-transactions/'.$financial)['data'] ?? [])]);
    }

    public function update(Request $request, int $financial): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'PUT', '/financial-transactions/'.$financial, $request->except(['_token', '_method']));

        return redirect()->route('financial.show', $financial)->with('success', 'Lançamento atualizado com sucesso.');
    }

    public function markPaid(Request $request, int $financial): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'POST', '/financial-transactions/'.$financial.'/pay', $request->except(['_token', '_method']));

        return redirect()->route('financial.receipt', ['financial' => $financial, 'format' => 'a4'])->with('success', 'Pagamento registrado com sucesso.');
    }

    public function reversePayment(Request $request, int $financial): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'POST', '/financial-transactions/'.$financial.'/reverse', $request->except(['_token', '_method']));

        return redirect()->route('financial.show', $financial)->with('success', 'Pagamento estornado com sucesso.');
    }

    public function destroy(Request $request, int $financial): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'DELETE', '/financial-transactions/'.$financial);

        return redirect()->route('financial.index')->with('success', 'Lançamento cancelado com sucesso.');
    }

    private function paginator(array $payload): LengthAwarePaginator
    {
        $meta = $payload['meta'] ?? [];

        return new LengthAwarePaginator(collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->transaction($item)), (int) ($meta['total'] ?? 0), (int) ($meta['per_page'] ?? 30), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]);
    }

    private function transaction(array $item): Fluent
    {
        $transaction = new Fluent($item);
        $transaction->due_date = ! empty($item['due_date']) ? Carbon::parse($item['due_date']) : null;
        $transaction->paid_at = ! empty($item['paid_at']) ? Carbon::parse($item['paid_at']) : null;
        $transaction->student = isset($item['student']) && $item['student'] !== null ? new Fluent(['user' => new Fluent(['name' => $item['student']['name'] ?? null])]) : null;
        $transaction->unit = isset($item['unit']) && $item['unit'] !== null ? new Fluent($item['unit']) : null;

        return $transaction;
    }
}
