<?php

namespace App\Tests;

use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class FakeApi
{
    public array $requests = [];

    private array $responses = [];

    private ?JsonMockResponse $fallback = null;

    public function respond(string $path, array $body, int $status = 200): void
    {
        $this->responses[$path] = new JsonMockResponse($body, ['http_code' => $status]);
    }

    public function failAll(int $status, array $body = []): void
    {
        $this->fallback = new JsonMockResponse($body, ['http_code' => $status]);
    }

    public function __invoke(string $method, string $url, array $options): JsonMockResponse
    {
        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'store' => $options['normalized_headers']['x-store-domain'][0] ?? null,
        ];

        $response = $this->responses[parse_url($url, \PHP_URL_PATH)] ?? $this->fallback;
        if (null === $response) {
            throw new \LogicException("La prueba no simula {$method} {$url}.");
        }

        return clone $response;
    }
}
