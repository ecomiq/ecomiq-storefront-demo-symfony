<?php

namespace App\Ecomiq;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class Storefront
{
    private readonly HttpClientInterface $client;

    public function __construct(
        HttpClientInterface $client,
        #[Autowire(env: 'ECOMIQ_API_URL')] private readonly string $baseUrl,
        #[Autowire(env: 'ECOMIQ_STORE')] public readonly string $store,
    ) {
        if ('' === $store) {
            throw new \RuntimeException('Falta ECOMIQ_STORE. Escribe el slug de tu tienda en .env.local.');
        }

        $this->client = $client->withOptions([
            'headers' => ['Accept' => 'application/json', 'x-Store-Domain' => $store],
            'max_duration' => 20,
        ]);
    }

    public function settings(): array
    {
        return $this->send('GET', ['v1', 'settings']);
    }

    public function products(int $page, int $pageSize, string $search): array
    {
        $query = ['page' => $page, 'pageSize' => $pageSize];
        if ('' !== $search) {
            $query['search'] = $search;
        }

        return $this->send('GET', ['v1', 'products'], query: $query);
    }

    public function product(string $slug): array
    {
        return $this->send('GET', ['v1', 'products', $slug]);
    }

    public function createCart(): array
    {
        return $this->send('POST', ['v1', 'carts'], json: new \stdClass());
    }

    public function cart(string $token): array
    {
        return $this->send('GET', ['v1', 'carts', $token]);
    }

    public function addItem(string $token, string $variantId, int $quantity): array
    {
        return $this->send('POST', ['v1', 'carts', $token, 'items'], json: [
            'variantId' => $variantId,
            'quantity' => $quantity,
        ]);
    }

    public function updateItem(string $token, string $itemId, int $quantity): array
    {
        return $this->send('PATCH', ['v1', 'carts', $token, 'items', $itemId], json: ['quantity' => $quantity]);
    }

    public function removeItem(string $token, string $itemId): void
    {
        $this->send('DELETE', ['v1', 'carts', $token, 'items', $itemId]);
    }

    public function updateBuyer(string $token, array $buyer): array
    {
        return $this->send('PATCH', ['v1', 'carts', $token, 'buyer'], json: $buyer);
    }

    public function updateShippingAddress(string $token, array $address): array
    {
        return $this->send('PATCH', ['v1', 'carts', $token, 'addresses'], json: ['shippingAddress' => $address]);
    }

    public function shippingOptions(string $token): array
    {
        return $this->send('GET', ['v1', 'carts', $token, 'shipping-options']);
    }

    public function setShippingMethod(string $token, array $method): array
    {
        return $this->send('PUT', ['v1', 'carts', $token, 'shipping-method'], json: $method);
    }

    public function checkout(string $token): array
    {
        return $this->send('GET', ['v1', 'carts', $token, 'checkout']);
    }

    public function placeOrder(string $token, string $paymentMethodCode): array
    {
        return $this->send('POST', ['v1', 'carts', $token, 'checkout'], json: ['paymentMethodCode' => $paymentMethodCode]);
    }

    public function orderStatus(string $statusToken): array
    {
        return $this->send('GET', ['v1', 'orders', 'status', $statusToken]);
    }

    public function departments(string $country): array
    {
        return $this->send('GET', ['v1', 'geo', 'departments'], query: ['countryCode' => $country]);
    }

    public function provinces(string $country, string $department): array
    {
        return $this->send('GET', ['v1', 'geo', 'provinces'], query: [
            'countryCode' => $country,
            'departmentCode' => $department,
        ]);
    }

    public function districts(string $country, string $province): array
    {
        return $this->send('GET', ['v1', 'geo', 'districts'], query: [
            'countryCode' => $country,
            'provinceCode' => $province,
        ]);
    }

    private function send(string $method, array $segments, array $query = [], array|\stdClass|null $json = null): array
    {
        $options = [];
        if ([] !== $query) {
            $options['query'] = $query;
        }
        if (null !== $json) {
            $options['json'] = $json;
        }
        $url = rtrim($this->baseUrl, '/').'/'.implode('/', array_map(rawurlencode(...), $segments));

        try {
            $response = $this->client->request($method, $url, $options);
            $status = $response->getStatusCode();
            $body = json_decode($response->getContent(false), true);
        } catch (TransportExceptionInterface $exception) {
            throw new ApiError(null, message: $exception->getMessage(), previous: $exception);
        }

        $body = \is_array($body) ? $body : [];
        if ($status >= 400) {
            $code = \is_string($body['code'] ?? null) ? $body['code'] : null;

            throw new ApiError($status, $code, (array) ($body['fieldErrors'] ?? []), trim($status.' '.($code ?? '-').' '.($body['detail'] ?? '')));
        }

        return $body;
    }
}
