<?php

namespace App\Http\Controllers;

use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/profile')['data'] ?? [];
        $user = new Fluent($payload['user'] ?? []);
        $activities = collect($payload['activities'] ?? [])->map(function (array $activity): Fluent {
            $item = new Fluent($activity);
            $item->created_at = ! empty($activity['created_at']) ? Carbon::parse($activity['created_at']) : null;

            return $item;
        });

        return view('profile.edit', compact('user', 'activities'));
    }

    public function update(Request $request): RedirectResponse
    {
        app(ApiWebClient::class)->send($request, 'PATCH', '/profile', $request->except('_token', '_method'));

        return redirect()->route('profile.edit')->with('status', 'profile-updated');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        app(ApiWebClient::class)->sendMultipart($request, 'POST', '/profile/avatar', [], ['avatar' => $request->file('avatar')]);

        return redirect()->route('profile.edit')->with('success', 'Avatar atualizado com sucesso.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', ['password' => ['required', 'current_password']]);
        app(ApiWebClient::class)->send($request, 'DELETE', '/profile', $request->only('password'));

        return redirect('/');
    }
}
