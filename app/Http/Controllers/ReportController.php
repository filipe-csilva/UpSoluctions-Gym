<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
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

    public function pdf(Request $request): View
    {
        $payload = $this->api($request, '/reports/pdf');

        return view('reports.print', ['title' => $payload['title'], 'from' => Carbon::parse($payload['period']['from']), 'to' => Carbon::parse($payload['period']['to']), 'unitName' => $payload['unit_name'], 'generatedAt' => now(), 'headers' => $payload['headers'], 'rows' => $payload['rows'], 'companyName' => 'GymControl']);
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
