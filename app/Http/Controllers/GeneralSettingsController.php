<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GeneralSettingsController extends Controller
{
    public function __construct(private readonly ApiWebClient $api) {}

    public function index(Request $request): View
    {
        $payload = $this->api->get($request, '/settings');

        return view('settings.index', ['settings' => $payload['data'] ?? []]);
    }

    public function theme(Request $request): JsonResponse
    {
        return response()->json($this->api->get($request, '/settings/theme')['data'] ?? []);
    }

    public function update(Request $request): RedirectResponse
    {
        $payload = $request->except(['_token', '_method', 'logo_file', 'favicon_file']);
        if ($request->allFiles() !== []) {
            $this->api->sendMultipart($request, 'POST', '/settings', $payload, $request->allFiles());
        } else {
            $this->api->send($request, 'PUT', '/settings', $payload);
        }

        return back()->with('success', 'Configurações gerais atualizadas com sucesso.');
    }
}
