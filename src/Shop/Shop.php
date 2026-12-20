<?php

namespace App\Shop;

use App\Ecomiq\ApiError;
use App\Ecomiq\Storefront;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Service\ResetInterface;

final class Shop implements ResetInterface
{
    public const CART_COOKIE = 'ecomiq_cart';

    private ?array $store = null;

    private ?array $cart = null;

    private bool $cartLoaded = false;

    public function __construct(
        private readonly Storefront $api,
        private readonly CacheInterface $cache,
        private readonly RequestStack $requests,
    ) {
    }

    public function store(): array
    {
        return $this->store ??= $this->cache->get('ecomiq.store.'.rawurlencode($this->api->store), function (ItemInterface $item): array {
            $item->expiresAfter(300);

            return $this->api->settings()['store'];
        });
    }

    public function money(string $currency): Money
    {
        return new Money($currency, $this->store()['countryCode']);
    }

    public function cartToken(): ?string
    {
        $token = $this->requests->getCurrentRequest()?->cookies->get(self::CART_COOKIE);

        return \is_string($token) && self::isToken($token) ? $token : null;
    }

    public function cart(): ?array
    {
        if (!$this->cartLoaded) {
            $this->cart = $this->loadCart();
            $this->cartLoaded = true;
        }

        return $this->cart;
    }

    public function openCart(): ?array
    {
        $cart = $this->cart();

        return null !== $cart && [] !== $cart['items'] ? $cart : null;
    }

    public function cartCookie(string $token): Cookie
    {
        $secure = $this->requests->getCurrentRequest()?->isSecure() ?? false;

        return Cookie::create(self::CART_COOKIE, $token, new \DateTimeImmutable('+30 days'), '/', null, $secure, true, false, Cookie::SAMESITE_LAX);
    }

    public function layout(string $title): array
    {
        return [
            'storeName' => $this->store()['name'],
            'title' => $title,
            'cartCount' => (int) array_sum(array_column($this->cart()['items'] ?? [], 'quantity')),
            'year' => (int) date('Y'),
        ];
    }

    public function reset(): void
    {
        $this->store = null;
        $this->cart = null;
        $this->cartLoaded = false;
    }

    public static function fallbackLayout(): array
    {
        return ['storeName' => 'Tienda', 'title' => 'Algo salió mal', 'cartCount' => 0, 'year' => (int) date('Y')];
    }

    public static function isToken(string $value): bool
    {
        return 1 === preg_match('/^[A-Za-z0-9_-]+$/', $value);
    }

    private function loadCart(): ?array
    {
        $token = $this->cartToken();
        if (null === $token) {
            return null;
        }

        try {
            $cart = $this->api->cart($token);
        } catch (ApiError $error) {
            if ($error->isCartGone()) {
                return null;
            }

            throw $error;
        }

        return \in_array($cart['status'] ?? null, ['inProgress', 'abandoned'], true) ? $cart : null;
    }
}
