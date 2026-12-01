<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\ApiWebClient;
use App\Services\BrandingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Fluent;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $payload = $this->api($request, '/reports');

        return view('reports.index', ['units' => collect($payload['units'] ?? [])->map(static fn (array $unit): Fluent => new Fluent($unit)), 'from' => Carbon::parse($payload['period']['from']), 'to' => Carbon::parse($payload['period']['to']), 'unitId' => $request->integer('unit_id') ?: null, 'reportType' => $payload['type'], 'reportHeaders' => $payload['headers'], 'reportRows' => $payload['rows'], 'students' => $payload['students'], 'enrollments' => $payload['enrollments'], 'attendance' => $payload['attendance'], 'income' => $payload['income'], 'expenses' => $payload['expenses'], 'overdue' => $payload['overdue']]);
    }

    public function export(Request $request): StreamedResponse
    {
        $payload = $this->api($request, '/reports/export');

        return response()->streamDownload(function () use ($payload): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['GymControl']);
            fputcsv($handle, [$payload['title']]);
            fputcsv($handle, [$payload['headers']]);
            foreach ($payload['rows'] as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, 'relatorio-'.($payload['type'] ?? 'financial').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request, BrandingService $branding): View
    {
        $payload = $this->api($request, '/reports/pdf');
        $user = $request->user()?->loadMissing('unit');
        $canSelectUnit = $user?->role?->value === 'admin';
        $unit = $canSelectUnit && $request->filled('unit_id')
            ? Unit::query()->find($request->integer('unit_id'))
            : $user?->unit;
        $brand = $branding->forUnit($unit);
        $unitAddress = collect([
            $unit?->address,
            $unit?->number ? 'nº '.$unit->number : null,
            $unit?->neighborhood,
            $unit?->city,
            $unit?->state,
            $unit?->zip_code,
        ])->filter()->implode(', ');

        return view('reports.print', [
            'title' => $payload['title'],
            'from' => Carbon::parse($payload['period']['from']),
            'to' => Carbon::parse($payload['period']['to']),
            'unitName' => $payload['unit_name'],
            'generatedAt' => now(),
            'headers' => $payload['headers'],
            'rows' => $payload['rows'],
            'companyName' => $unit?->name ?? $brand['company_name'] ?? config('app.name', 'GymControl'),
            'companyDocument' => $brand['company_document'] ?? null,
            'companyPhone' => $unit?->phone ?? $brand['company_phone'] ?? null,
            'companyEmail' => $unit?->email ?? $brand['company_email'] ?? null,
            'companyAddress' => $unitAddress ?: ($brand['company_address'] ?? null),
            'logoUrl' => $brand['brand_logo_url'] ?? null,
        ]);
    }

    public function excel(Request $request): StreamedResponse
    {
        $payload = $this->api($request, '/reports/excel');

        return response()->streamDownload(function () use ($payload): void {
            echo '<table><tr><th colspan="'.count($payload['headers']).'">GymControl</th></tr><tr><th colspan="'.count($payload['headers']).'">'.e($payload['title']).'</th></tr><tr>'.collect($payload['headers'])->map(fn (string $header): string => '<th>'.e($header).'</th>')->implode('').'</tr>';
            foreach ($payload['rows'] as $row) {
                echo '<tr>'.collect($row)->map(fn ($value): string => '<td>'.e((string) $value).'</td>')->implode('').'</tr>';
            }
            echo '</table>';
        }, 'relatorio-'.($payload['type'] ?? 'financial').'.xls', ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function api(Request $request, string $path): array
    {
        return app(ApiWebClient::class)->get($request, $path, $request->only(['type', 'from', 'to', 'unit_id']));
    }
}
