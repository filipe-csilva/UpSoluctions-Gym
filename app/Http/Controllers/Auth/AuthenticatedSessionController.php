<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\ApiWebClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        try {
            $payload = app(ApiWebClient::class)->publicSend($request, 'POST', '/auth/login', $request->only(['email', 'password']));
        } catch (ValidationException) {
            throw ValidationException::withMessages(['email' => 'Usuário ou senha inválidos.']);
        }
        Auth::loginUsingId((int) ($payload['user']['id'] ?? 0), $request->boolean('remember'));
        RateLimiter::clear($request->throttleKey());
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'POST', '/auth/logout');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
