<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\JwtTokenService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request, JwtTokenService $tokens): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! $user->active || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Credenciais inválidas.']);
        }

        return response()->json([
            'token' => $tokens->issue($user),
            'token_type' => 'Bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => new UserResource($user->load('unit')),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('unit'));
    }

    public function logout(Request $request, JwtTokenService $tokens): JsonResponse
    {
        $header = (string) $request->header('Authorization');
        if (str_starts_with($header, 'Bearer ')) {
            $tokens->revoke(trim(substr($header, 7)));
        }

        return response()->json(['message' => 'Token invalidado.']);
    }

    public function confirmPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($data['password'], (string) $request->user()->password)) {
            throw ValidationException::withMessages(['password' => __('auth.password')]);
        }

        return response()->json(['message' => 'Senha confirmada.']);
    }

    public function verificationStatus(Request $request): JsonResponse
    {
        return response()->json(['verified' => $request->user()->hasVerifiedEmail()]);
    }

    public function sendVerificationNotification(Request $request): JsonResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->json(['message' => 'Link de verificação enviado.']);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'hash' => ['required', 'string'],
        ]);
        $user = $request->user();

        abort_unless((int) $data['id'] === (int) $user->id, 403);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $data['hash']), 403);

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return response()->json(['message' => 'E-mail verificado.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $status = Password::sendResetLink($data);

        return response()->json(['status' => $status], $status === Password::RESET_LINK_SENT ? 200 : 422);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', Rules\Password::defaults()]]);
        $status = Password::reset($data, function (User $user) use ($data): void {
            $user->forceFill([
                'password' => Hash::make($data['password']),
                'remember_token' => Str::random(60),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        });

        return response()->json(['status' => $status], $status === Password::PASSWORD_RESET ? 200 : 422);
    }
}
