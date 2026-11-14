<?php

namespace App\Services;

use App\Models\RevokedJwtToken;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class JwtTokenService
{
    public function issue(User $user): string
    {
        $issuedAt = time();

        return JWT::encode([
            'iss' => config('jwt.issuer'),
            'sub' => $user->getKey(),
            'iat' => $issuedAt,
            'exp' => $issuedAt + (config('jwt.ttl') * 60),
            'jti' => (string) Str::uuid(),
            'role' => $user->role?->value,
        ], $this->secret(), 'HS256');
    }

    public function userFromToken(string $token): ?User
    {
        try {
            $payload = JWT::decode($token, new Key($this->secret(), 'HS256'));
            $userId = (int) ($payload->sub ?? 0);
            $jti = (string) ($payload->jti ?? '');
        } catch (Throwable) {
            return null;
        }

        if ($jti === '' || RevokedJwtToken::query()->where('jti', $jti)->where('expires_at', '>', now())->exists()) {
            return null;
        }

        return User::query()->whereKey($userId)->where('active', true)->first();
    }

    public function revoke(string $token): void
    {
        try {
            $payload = JWT::decode($token, new Key($this->secret(), 'HS256'));
            $jti = (string) ($payload->jti ?? '');
            $expiresAt = (int) ($payload->exp ?? 0);
        } catch (Throwable) {
            return;
        }

        if ($jti === '' || $expiresAt <= time()) {
            return;
        }

        RevokedJwtToken::query()->updateOrCreate(
            ['jti' => $jti],
            ['expires_at' => date('Y-m-d H:i:s', $expiresAt)],
        );
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        if (mb_strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET deve possuir pelo menos 32 caracteres.');
        }

        return $secret;
    }
}
