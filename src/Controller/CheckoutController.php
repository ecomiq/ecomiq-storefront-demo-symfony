<?php

namespace App\Controller;

use App\Ecomiq\ApiError;
use App\Shop\BuyerMessage;
use App\Shop\Format;
use App\Shop\Money;
use App\Shop\Shop;
use App\Shop\Summary;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CheckoutController extends ShopController
{
    private const FIELDS = ['email', 'phone', 'firstName', 'lastName', 'address1', 'address2', 'departmentCode', 'provinceCode', 'districtCode'];

    private const LOCATION = 'Elige la ubicación completa de la dirección.';

    #[Route('/checkout', name: 'checkout', methods: ['GET'])]
    public function details(): Response
    {
        $cart = $this->shop->openCart();
        if (null === $cart) {
            return $this->redirectToRoute('cart');
        }

        $address = $cart['shippingAddress'] ?? [];
        $form = [
            'email' => $cart['email'] ?? '',
            'phone' => $cart['phone'] ?? '',
            'firstName' => $cart['firstName'] ?? '',
            'lastName' => $cart['lastName'] ?? '',
            'address1' => $address['address1'] ?? '',
            'address2' => $address['address2'] ?? '',
            'departmentCode' => $address['departmentCode'] ?? '',
            'provinceCode' => $address['provinceCode'] ?? '',
            'districtCode' => $address['districtCode'] ?? '',
        ];

        return $this->detailsPage($cart, $form, $this->areas($form['departmentCode'], $form['provinceCode']));
    }

    #[Route('/checkout', name: 'checkout_save', methods: ['POST'])]
    public function saveDetails(Request $request): Response
    {
        $this->checkForm($request);
        $cart = $this->shop->openCart();
        if (null === $cart) {
            return $this->redirectToRoute('cart');
        }

        $form = [];
        foreach (self::FIELDS as $field) {
            $form[$field] = trim($request->getPayload()->getString($field));
        }

        $areas = $this->areas($form['departmentCode'], $form['provinceCode']);
        $department = self::find($areas['departments'], $form['departmentCode']);
        $province = self::find($areas['provinces'], $form['provinceCode']);
        $district = self::find($areas['districts'], $form['districtCode']);
        if (null === $department || null === $province || ([] !== $areas['districts'] && null === $district)) {
            return $this->detailsPage($cart, $form, $areas, self::LOCATION);
        }

        try {
            $this->api->updateBuyer($cart['token'], [
                'email' => $form['email'],
                'phone' => $form['phone'],
                'firstName' => $form['firstName'],
                'lastName' => $form['lastName'],
            ]);
            $this->api->updateShippingAddress($cart['token'], [
                'name' => $form['firstName'].' '.$form['lastName'],
                'phone' => $form['phone'],
                'address1' => $form['address1'],
                'address2' => Format::orNull($form['address2']),
                'department' => $department['name'],
                'departmentCode' => $department['code'],
                'province' => $province['name'],
                'provinceCode' => $province['code'],
                'district' => $district['name'] ?? null,
                'districtCode' => $district['code'] ?? null,
                'city' => $province['name'],
                'countryCode' => $this->country(),
            ]);
        } catch (ApiError $error) {
            if (!$error->isRejection()) {
                throw $error;
            }

            return $this->detailsPage($cart, $form, $areas, BuyerMessage::from($error));
        }

        return $this->redirectToRoute('checkout_shipping');
    }

    #[Route('/checkout/shipping', name: 'checkout_shipping', methods: ['GET'])]
    public function shipping(): Response
    {
        $cart = $this->shop->openCart();
        if (null === $cart) {
            return $this->redirectToRoute('cart');
        }
        if (empty($cart['shippingAddress'])) {
            return $this->redirectToRoute('checkout');
        }

        $groups = $this->api->shippingOptions($cart['token'])['groups'] ?? [];
        if ([] === $groups) {
            return $this->redirectToRoute('checkout_payment');
        }

        $money = $this->shop->money($cart['currencyCode']);
        $choices = [];
        foreach ($groups as $index => $group) {
            $chosen = array_find(
                $cart['shippingMethods'] ?? [],
                fn (array $method): bool => ($method['sellerId'] ?? null) === ($group['sellerId'] ?? null)
                    && ($method['shippingProfileId'] ?? null) === ($group['shippingProfileId'] ?? null),
            );
            $chosenKey = null === $chosen ? null : self::rateKey($chosen);

            $rates = [];
            foreach ($group['rates'] ?? [] as $position => $rate) {
                $key = self::rateKey($rate);
                $price = $money->rate($rate['price'], $rate['discountedPrice'] ?? null);
                $rates[] = [
                    'key' => $key,
                    'name' => $rate['displayName'] ?? $rate['name'],
                    'detail' => self::rateDetail($rate),
                    'price' => $price['price'],
                    'original' => $price['original'],
                    'checked' => null === $chosenKey ? 0 === $position : $chosenKey === $key,
                ];
            }

            $choices[] = [
                'legend' => self::groupLegend($index, \count($groups), $group['sellerName'] ?? null),
                'field' => "rate_{$index}",
                'rates' => $rates,
            ];
        }

        return $this->page('checkout/shipping.html.twig', 'Envío', [
            'summary' => Summary::from($cart, $money),
            'contact' => Format::contact($cart),
            'address' => Format::address($cart['shippingAddress']),
            'groups' => $choices,
        ]);
    }

    #[Route('/checkout/shipping', name: 'checkout_shipping_save', methods: ['POST'])]
    public function saveShipping(Request $request): RedirectResponse
    {
        $this->checkForm($request);
        $cart = $this->shop->openCart();
        if (null === $cart) {
            return $this->redirectToRoute('cart');
        }

        $selections = [];
        foreach ($this->api->shippingOptions($cart['token'])['groups'] ?? [] as $index => $group) {
            $key = $request->getPayload()->getString("rate_{$index}");
            $rate = array_find($group['rates'] ?? [], fn (array $rate): bool => self::rateKey($rate) === $key);
            if (null === $rate) {
                $this->addFlash('notice', 'Elige un envío.');

                return $this->redirectToRoute('checkout_shipping');
            }

            $selections[] = [
                'sellerId' => $group['sellerId'] ?? null,
                'shippingProfileId' => $group['shippingProfileId'] ?? null,
                'shippingMethodId' => $rate['shippingMethodId'],
                'rateId' => $rate['rateId'] ?? null,
                'target' => $rate['target'],
                'targetId' => $rate['targetId'] ?? null,
                'serviceCode' => $rate['serviceCode'] ?? null,
            ];
        }

        try {
            foreach ($selections as $selection) {
                $this->api->setShippingMethod($cart['token'], $selection);
            }
        } catch (ApiError $error) {
            return $this->rejected($error, 'checkout_shipping');
        }

        return $this->redirectToRoute('checkout_payment');
    }

    #[Route('/checkout/payment', name: 'checkout_payment', methods: ['GET'])]
    public function payment(): Response
    {
        $cart = $this->shop->openCart();
        if (null === $cart) {
            return $this->redirectToRoute('cart');
        }
        if (empty($cart['shippingAddress'])) {
            return $this->redirectToRoute('checkout');
        }
        $needsShipping = \in_array(true, array_column($cart['items'], 'requiresShipping'), true);
        if ($needsShipping && [] === ($cart['shippingMethods'] ?? [])) {
            return $this->redirectToRoute('checkout_shipping');
        }

        $checkout = $this->api->checkout($cart['token']);
        $cart = $checkout['cart'];
        $money = $this->shop->money($cart['currencyCode']);

        $methods = [];
        foreach ($checkout['paymentMethods']['methods'] ?? [] as $method) {
            if (!$method['isActive'] || 'embedded' === ($method['checkoutMode'] ?? null)) {
                continue;
            }
            $methods[] = [
                'code' => $method['code'],
                'name' => $method['name'],
                'description' => Format::orNull($method['description'] ?? null),
            ];
        }

        return $this->page('checkout/payment.html.twig', 'Pago', [
            'summary' => Summary::from($cart, $money),
            'contact' => Format::contact($cart),
            'address' => Format::address($cart['shippingAddress'] ?? []),
            'shipping' => self::shippingLine($money, $cart),
            'methods' => $methods,
        ]);
    }

    #[Route('/checkout/payment', name: 'checkout_place_order', methods: ['POST'])]
    public function placeOrder(Request $request): RedirectResponse
    {
        $this->checkForm($request);
        $cart = $this->shop->openCart();
        if (null === $cart) {
            return $this->redirectToRoute('cart');
        }

        try {
            $order = $this->api->placeOrder($cart['token'], $request->getPayload()->getString('paymentMethodCode'));
        } catch (ApiError $error) {
            return $this->rejected($error, 'checkout_payment');
        }

        $payment = $order['payment'] ?? null;
        $redirectUrl = 'redirect' === ($payment['actionKind'] ?? null) ? ($payment['action']['url'] ?? null) : null;
        $response = null === $redirectUrl
            ? $this->redirectToRoute('order', ['token' => $order['statusToken']])
            : $this->redirect($redirectUrl);
        $response->headers->clearCookie(Shop::CART_COOKIE);

        return $response;
    }

    private function detailsPage(array $cart, array $form, array $areas, ?string $notice = null): Response
    {
        return $this->page('checkout/details.html.twig', 'Datos de envío', [
            'summary' => Summary::from($cart, $this->shop->money($cart['currencyCode'])),
            'form' => $form,
            'notice' => $notice,
            'labels' => self::areaLabels($this->country()),
            'departments' => self::choices($areas['departments'], $form['departmentCode']),
            'provinces' => self::choices($areas['provinces'], $form['provinceCode']),
            'districts' => self::choices($areas['districts'], $form['districtCode']),
        ], null === $notice ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    private function areas(string $departmentCode, string $provinceCode): array
    {
        $country = $this->country();
        $departments = $this->api->departments($country);
        $provinces = null === self::find($departments, $departmentCode) ? [] : $this->api->provinces($country, $departmentCode);
        $districts = null === self::find($provinces, $provinceCode) ? [] : $this->api->districts($country, $provinceCode);

        return ['departments' => $departments, 'provinces' => $provinces, 'districts' => $districts];
    }

    private function country(): string
    {
        return $this->shop->store()['countryCode'];
    }

    private static function find(array $areas, string $code): ?array
    {
        return array_find($areas, fn (array $area): bool => $area['code'] === $code);
    }

    private static function choices(array $areas, string $selected): array
    {
        return array_map(fn (array $area): array => [
            'code' => $area['code'],
            'name' => $area['name'],
            'selected' => $area['code'] === $selected,
        ], $areas);
    }

    private static function areaLabels(string $country): array
    {
        return match ($country) {
            'PE' => ['level1' => 'Departamento', 'level2' => 'Provincia', 'level3' => 'Distrito'],
            'CO' => ['level1' => 'Departamento', 'level2' => 'Municipio', 'level3' => 'Localidad'],
            default => ['level1' => 'Región', 'level2' => 'Ciudad', 'level3' => 'Distrito'],
        };
    }

    private static function rateKey(array $rate): string
    {
        return implode('|', [
            $rate['shippingMethodId'],
            $rate['rateId'] ?? '',
            $rate['target'],
            $rate['targetId'] ?? '',
            $rate['serviceCode'] ?? '',
        ]);
    }

    private static function rateDetail(array $rate): ?string
    {
        $description = Format::orNull($rate['description'] ?? null);
        if (null !== $description) {
            return $description;
        }

        return match ($days = $rate['estimatedDeliveryDays'] ?? null) {
            null => null,
            1 => 'Entrega en 1 día',
            default => "Entrega en {$days} días",
        };
    }

    private static function groupLegend(int $index, int $count, ?string $seller): string
    {
        if (1 === $count) {
            return 'Envío';
        }

        $legend = 'Envío '.($index + 1)." de {$count}";
        $seller = Format::orNull($seller);

        return null === $seller ? $legend : "{$legend} · {$seller}";
    }

    private static function shippingLine(Money $money, array $cart): ?string
    {
        $methods = $cart['shippingMethods'] ?? [];
        if ([] === $methods) {
            return null;
        }

        $price = $money->orFree($cart['totals']['shippingTotal']);
        $names = array_filter(array_column($methods, 'name'), fn (?string $name): bool => null !== $name && '' !== $name);

        return [] === $names ? $price : implode(', ', $names)." · {$price}";
    }
}
