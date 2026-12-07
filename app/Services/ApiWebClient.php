<?php

namespace App\Services;

use App\Http\Middleware\ApiJwtMiddleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ApiWebClient
{
    /**
     * Dispatch a request through the versioned API using the current user's JWT.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(Request $request, string $path, array $query = []): array
    {
        return $this->dispatch($request, 'GET', $path, $query);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function send(Request $request, string $method, string $path, array $payload = []): array
    {
        return $this->dispatch($request, strtoupper($method), $path, [], $payload);
    }

    /**
     * Dispatch a public API request without a JWT, used only by public auth flows.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function publicSend(Request $request, string $method, string $path, array $payload = []): array
    {
        return $this->dispatch($request, strtoupper($method), $path, [], $payload, [], true, false);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $files
     * @return array<string, mixed>
     */
    public function sendMultipart(Request $request, string $method, string $path, array $payload = [], array $files = []): array
    {
        return $this->dispatch($request, strtoupper($method), $path, [], $payload, $files, false);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function dispatch(Request $request, string $method, string $path, array $query = [], array $payload = [], array $files = [], bool $json = true, bool $authenticated = true): array
    {
        $headers = [
            'HTTP_ACCEPT' => 'application/json',
            ...($json ? ['CONTENT_TYPE' => 'application/json'] : []),
        ];
        if ($authenticated) {
            $headers['HTTP_AUTHORIZATION'] = 'Bearer '.app(JwtTokenService::class)->issue($request->user());
        }

        $requestParameters = $json ? $query : ($payload !== [] ? $payload : $query);

        $apiRequest = Request::create(
            '/api/v1/'.ltrim($path, '/'),
            $method,
            $requestParameters,
            [],
            $files,
            $headers,
            $json && $payload !== [] ? json_encode($payload, JSON_THROW_ON_ERROR) : null,
        );
        if ($authenticated) {
            $apiRequest->attributes->set(ApiJwtMiddleware::INTERNAL_USER_ATTRIBUTE, $request->user());
        }

        $originalRequest = app('request');
        try {
            $response = app()->handle($apiRequest);
        } finally {
            app()->instance('request', $originalRequest);
        }

        if ($response->getStatusCode() >= 400) {
            if ($response->getStatusCode() === 422) {
                $validation = json_decode((string) $response->getContent(), true);

                if (isset($validation['status'])) {
                    throw ValidationException::withMessages(['status' => $validation['status']]);
                }

                throw ValidationException::withMessages($validation['errors'] ?? ['form' => $validation['message'] ?? 'Dados inválidos.']);
            }

            throw new HttpResponseException($response);
        }

        $payload = json_decode((string) $response->getContent(), true);

        if (! is_array($payload)) {
            throw new RuntimeException('A API retornou uma resposta inválida.');
        }

        return $payload;
    }
}
