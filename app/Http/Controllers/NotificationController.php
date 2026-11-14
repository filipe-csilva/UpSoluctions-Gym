<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function read(Request $request, string $notification): RedirectResponse
    {
        $payload = app(ApiWebClient::class)->send($request, 'POST', '/notifications/'.$notification.'/read');

        return redirect()->to($payload['data']['url'] ?? route('panel'));
    }
}
