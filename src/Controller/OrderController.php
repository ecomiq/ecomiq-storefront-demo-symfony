<?php

namespace App\Controller;

use App\Ecomiq\ApiError;
use App\Shop\Format;
use App\Shop\Shop;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrderController extends ShopController
{
    private const TITLES = [
        'confirmed' => 'Pedido confirmado',
        'shipped' => 'Pedido enviado',
        'outForDelivery' => 'En reparto',
        'delivered' => 'Pedido entregado',
        'cancelled' => 'Pedido cancelado',
    ];

    private const PROGRESS = [
        'confirmed' => 'Confirmado',
        'shipped' => 'Enviado',
        'outForDelivery' => 'En reparto',
        'delivered' => 'Entregado',
    ];

    #[Route('/orders/{token}', name: 'order', methods: ['GET'])]
    public function show(string $token): Response
    {
        if (!Shop::isToken($token)) {
            return $this->notFound();
        }

        try {
            $status = $this->api->orderStatus($token);
        } catch (ApiError $error) {
            if (404 === $error->status) {
                return $this->notFound();
            }

            throw $error;
        }

        $timeZone = $this->shop->store()['timeZone'];
        $order = $status['order'];
        $money = $this->shop->money($order['currencyCode']);
        $due = $status['balanceDue'] > 0 ? $money->format($status['balanceDue']) : null;

        return $this->page('order.html.twig', "Pedido {$order['orderNumber']}", [
            'token' => $token,
            'number' => $order['orderNumber'],
            'title' => self::TITLES[$status['step']] ?? 'Pedido recibido',
            'date' => Format::longDate($order['orderDate'] ?? null, $timeZone),
            'progress' => self::progress($status['step']),
            'due' => $due,
            'instructions' => self::instructions($status, $timeZone),
            'lines' => array_map(fn (array $item): array => [
                'url' => isset($item['productHandle']) ? $this->generateUrl('product', ['slug' => $item['productHandle']]) : null,
                'image' => $item['thumbnail'] ?? null,
                'title' => $item['title'],
                'variant' => Format::variant($item['title'], $item['variantTitle'] ?? null),
                'quantity' => Format::quantity($item['quantity']),
                'total' => $money->format($item['subTotal']),
            ], $order['items'] ?? []),
            'shipTo' => self::shipTo($order),
            'subtotal' => $money->format($order['subTotal']),
            'shipping' => $money->orFree($order['shipping']),
            'discount' => $money->discount($order['discount']),
            'tax' => $money->tax($order['tax'] ?? 0),
            'total' => $money->format($order['total']),
        ]);
    }

    #[Route('/orders/{token}/payment-return', name: 'order_payment_return', methods: ['GET', 'POST'])]
    public function paymentReturn(string $token): RedirectResponse
    {
        $response = Shop::isToken($token)
            ? $this->redirectToRoute('order', ['token' => $token])
            : $this->redirectToRoute('catalog');
        $response->setCache(['private' => true, 'no_store' => true]);

        return $response;
    }

    private function notFound(): Response
    {
        return $this->message('Pedido no encontrado', 'No encontramos este pedido', 'Revisa el enlace del correo de tu pedido.', Response::HTTP_NOT_FOUND);
    }

    private static function progress(string $step): array
    {
        if ('cancelled' === $step) {
            return [];
        }

        $reached = array_search($step, array_keys(self::PROGRESS), true);
        $steps = [];
        foreach (array_values(self::PROGRESS) as $index => $label) {
            $steps[] = [
                'label' => $label,
                'done' => false !== $reached && $index <= $reached,
                'current' => $reached === $index,
            ];
        }

        return $steps;
    }

    private static function shipTo(array $order): ?array
    {
        $address = $order['shippingAddress'] ?? null;
        if (null === $address) {
            return null;
        }

        return [
            'name' => $address['name'] ?? '',
            'address' => Format::orNull($order['shippingAddressSummary'] ?? null) ?? Format::address($address),
        ];
    }

    private static function instructions(array $status, string $timeZone): ?array
    {
        if ($status['balanceDue'] <= 0) {
            return null;
        }

        $methods = $status['paymentMethods'] ?? [];
        $pending = $status['pendingPayment'] ?? null;
        if (null !== $pending) {
            $method = array_find($methods, fn (array $method): bool => $method['code'] === ($pending['paymentMethodCode'] ?? null));
            $expires = $pending['expiresAt'] ?? null;

            return [
                'method' => $method['name'] ?? 'Pago pendiente',
                'description' => Format::orNull($method['description'] ?? null),
                'accounts' => [],
                'phone' => null,
                'holder' => null,
                'code' => $pending['voucherCode'] ?? null,
                'qr' => $pending['qrImageUrl'] ?? null,
                'link' => $pending['actionUrl'] ?? null,
                'expires' => null === $expires ? null : (Format::longDate($expires, $timeZone) ?? $expires),
            ];
        }

        $payment = array_find(array_reverse($status['order']['payments'] ?? []), fn (array $payment): bool => 'pending' === $payment['paymentStatus']);
        $code = $payment['paymentCode'] ?? null;
        $method = null === $code ? null : array_find($methods, fn (array $method): bool => $method['code'] === $code);
        if (null === $method) {
            return null;
        }

        return [
            'method' => $method['name'],
            'description' => Format::orNull($method['description'] ?? null),
            'accounts' => array_map(self::accountLine(...), $method['bankAccounts'] ?? []),
            'phone' => $method['phoneNumber'] ?? null,
            'holder' => $method['accountHolder'] ?? null,
            'code' => null,
            'qr' => $method['qrImageUrl'] ?? null,
            'link' => null,
            'expires' => null,
        ];
    }

    private static function accountLine(array $account): string
    {
        $kind = match ($account['accountType'] ?? null) {
            'savings' => 'Cuenta de ahorros',
            'checking' => 'Cuenta corriente',
            default => 'Cuenta',
        };
        $line = "{$account['bankName']} · {$kind} {$account['accountNumber']} · {$account['accountHolder']}";
        if (isset($account['interbankAccountNumber'])) {
            $line .= " · CCI {$account['interbankAccountNumber']}";
        }

        return $line;
    }
}
