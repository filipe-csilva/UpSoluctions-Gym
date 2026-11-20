<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ApiWebClient;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            $status = app(ApiWebClient::class)->publicSend($request, 'POST', '/auth/forgot-password', $request->only('email'))['status'] ?? 'passwords.user';
        } catch (HttpResponseException $exception) {
            $status = json_decode((string) $exception->getResponse()->getContent(), true)['status'] ?? 'passwords.user';
        } catch (ValidationException $exception) {
            $status = $exception->errors()['status'][0] ?? 'passwords.user';
        }

        if ($status !== 'passwords.sent') {
            $message = $status === 'passwords.user'
                ? 'E-mail não localizado. Verifique o endereço informado.'
                : 'Não foi possível enviar o e-mail de recuperação. Tente novamente.';

            return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
        }

        return redirect()->route('login')->with('success', 'E-mail de recuperação enviado com sucesso.');
    }
}
