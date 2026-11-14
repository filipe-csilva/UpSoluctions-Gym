<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ApiWebClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validateWithBag('updatePassword', ['current_password' => ['required', 'current_password'], 'password' => ['required', Password::defaults(), 'confirmed']]);
        app(ApiWebClient::class)->send($request, 'PUT', '/auth/password', $request->except(['_token', '_method']));

        return back()->with('status', 'password-updated');
    }
}
