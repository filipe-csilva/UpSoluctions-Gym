<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\UnitExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnitExportController extends Controller
{
    public function __invoke(Request $request, Unit $unit, UnitExportService $exports): BinaryFileResponse
    {
        abort_unless($request->user()->role?->value === 'admin', 403);

        $path = $exports->createSql($unit);

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/sql',
        ])->deleteFileAfterSend(true);
    }
}
