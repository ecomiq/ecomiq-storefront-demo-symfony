<?php

namespace App\Controller;

use App\Ecomiq\ApiError;
use App\Shop\BuyerMessage;
use App\Shop\Format;
use App\Shop\Summary;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CartController extends ShopController
{
    #[Route('/cart', name: 'cart', methods: ['GET'])]
    public function show(): Response
    {
        $cart = $this->shop->openCart();
        if (null === $cart) {
            return $this->page('cart.html.twig', 'Carrito', ['lines' => []]);
        }

        $money = $this->shop->money($cart['currencyCode']);
        $lines = array_map(fn (array $item): array => [
            'id' => $item['id'],
            'url' => isset($item['productHandle']) ? $this->generateUrl('product', ['slug' => $item['productHandle']]) : $this->generateUrl('catalog'),
            'title' => $item['title'],
            'variant' => Format::variant($item['title'], $item['variantLabel'] ?? null),
            'image' => $item['thumbnail'] ?? null,
            'unitPrice' => $money->format($item['unitPrice']),
            'quantity' => $item['quantity'],
            'less' => max(0, $item['quantity'] - 1),
            'more' => $item['quantity'] + 1,
            'total' => $money->format($item['unitPrice'] * $item['quantity']),
        ], $cart['items']);
        $totals = $cart['totals'];

        return $this->page('cart.html.twig', 'Carrito', [
            'count' => (int) array_sum(array_column($cart['items'], 'quantity')),
            'lines' => $lines,
            'subtotal' => $money->format($totals['subtotal']),
            'discount' => $money->discount(Summary::itemsDiscount($totals)),
            'shipping' => [] === ($cart['shippingMethods'] ?? []) ? null : $money->orFree($totals['shippingTotal']),
            'shippingPromotions' => Summary::shippingPromotions($cart, $money),
            'tax' => $money->tax($totals['taxTotal'] ?? 0),
            'total' => $money->format($totals['total']),
        ]);
    }

    #[Route('/cart/items', name: 'cart_add', methods: ['POST'])]
    public function add(Request $request): RedirectResponse
    {
        $this->checkForm($request);
        $form = $request->getPayload();
        $token = $this->shop->cartToken() ?? $this->api->createCart()['token'];

        try {
            $token = $this->addItem($token, $form->getString('variantId'), $form->getInt('quantity', 1));
            $response = $this->redirectToRoute($form->getBoolean('buy') ? 'checkout' : 'cart');
        } catch (ApiError $error) {
            if (!$error->isRejection()) {
                throw $error;
            }

            $this->addFlash('notice', BuyerMessage::from($error));
            $response = $this->redirectToRoute('product', ['slug' => $form->getString('slug')]);
        }

        $response->headers->setCookie($this->shop->cartCookie($token));

        return $response;
    }

    #[Route('/cart/items/{item}', name: 'cart_update', methods: ['POST'])]
    public function update(Request $request, string $item): RedirectResponse
    {
        $this->checkForm($request);
        $token = $this->shop->cartToken();
        if (null !== $token) {
            try {
                $this->api->updateItem($token, $item, $request->getPayload()->getInt('quantity'));
            } catch (ApiError $error) {
                return $this->rejected($error, 'cart');
            }
        }

        return $this->redirectToRoute('cart');
    }

    #[Route('/cart/items/{item}/remove', name: 'cart_remove', methods: ['POST'])]
    public function remove(Request $request, string $item): RedirectResponse
    {
        $this->checkForm($request);
        $token = $this->shop->cartToken();
        if (null !== $token) {
            try {
                $this->api->removeItem($token, $item);
            } catch (ApiError $error) {
                return $this->rejected($error, 'cart');
            }
        }

        return $this->redirectToRoute('cart');
    }

    private function addItem(string $token, string $variantId, int $quantity): string
    {
        try {
            $this->api->addItem($token, $variantId, $quantity);

            return $token;
        } catch (ApiError $error) {
            if (!$error->isCartGone()) {
                throw $error;
            }
        }

        $token = $this->api->createCart()['token'];
        $this->api->addItem($token, $variantId, $quantity);

        return $token;
    }
}
