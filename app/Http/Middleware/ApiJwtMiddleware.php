<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiJwtMiddleware
{
    /**
     * Request attribute holding the session user when the web panel dispatches an internal API request.
     *
     * Attributes are set only by server code, so an external client cannot fill it.
     */
    public const INTERNAL_USER_ATTRIBUTE = 'api.internal_user';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->internalUser($request) ?? $this->tokenUser($request);

        if ($user === null) {
            return response()->json(['message' => $this->hasBearerToken($request) ? 'Token JWT inválido ou expirado.' : 'Token JWT ausente.'], 401);
        }

        $request->setUserResolver(static fn () => $user);

        return $next($request);
    }

    private function internalUser(Request $request): ?User
    {
        $user = $request->attributes->get(self::INTERNAL_USER_ATTRIBUTE);

        if (! $user instanceof User) {
            return null;
        }

        return ($user->active ?? $user->refresh()->active) ? $user : null;
    }

    private function tokenUser(Request $request): ?User
    {
        if (! $this->hasBearerToken($request)) {
            return null;
        }

        return app(JwtTokenService::class)->userFromToken(trim(substr((string) $request->header('Authorization'), 7)));
    }

    private function hasBearerToken(Request $request): bool
    {
        return str_starts_with((string) $request->header('Authorization'), 'Bearer ');
    }
}
