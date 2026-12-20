<?php

namespace App\Tests\Functional;

use App\Tests\FakeApi;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;

final class ShippingPromotionTest extends WebTestCase
{
    private const PROMOTION = "<dd class=\"totals-promotion\"><span>Envío gratis</span><span>-S/\u{a0}15.00</span></dd>";

    public function testStrikesTheShippingPricesLoweredByAPromotion(): void
    {
        $client = $this->clientWithCart();

        $client->request('GET', '/checkout/shipping');

        $this->assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        $this->assertStringContainsString("<span class=\"choice-price\"><s>S/\u{a0}15.00</s>Gratis</span>", $html);
        $this->assertStringContainsString("<span class=\"choice-price\"><s>S/\u{a0}25.00</s>S/\u{a0}10.00</span>", $html);
        $this->assertStringContainsString('<span class="choice-price">Gratis</span>', $html);
        $this->assertStringContainsString(self::PROMOTION, $html);
        $this->assertStringNotContainsString('Descuentos', $html);
    }

    public function testListsTheShippingPromotionUnderShippingInTheCart(): void
    {
        $client = $this->clientWithCart();

        $client->request('GET', '/cart');

        $this->assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        $this->assertStringContainsString(self::PROMOTION, $html);
        $this->assertStringNotContainsString('Descuentos', $html);
    }

    private function clientWithCart(): KernelBrowser
    {
        $client = static::createClient();
        $client->getCookieJar()->set(new Cookie('ecomiq_cart', 'cart-1'));
        $api = static::getContainer()->get(FakeApi::class);
        $api->respond('/v1/settings', [
            'store' => ['name' => 'Demo', 'currency' => 'PEN', 'countryCode' => 'PE', 'timeZone' => 'America/Lima'],
        ]);
        $api->respond('/v1/carts/cart-1/shipping-options', [
            'groups' => [[
                'sellerId' => null,
                'shippingProfileId' => null,
                'sellerName' => null,
                'rates' => [
                    ['shippingMethodId' => 'standard', 'name' => 'Estándar', 'target' => 'automatic', 'price' => 15, 'discountedPrice' => 0, 'estimatedDeliveryDays' => 3],
                    ['shippingMethodId' => 'express', 'name' => 'Express', 'target' => 'automatic', 'price' => 25, 'discountedPrice' => 10, 'estimatedDeliveryDays' => 1],
                    ['shippingMethodId' => 'pickup', 'name' => 'Recojo en tienda', 'target' => 'automatic', 'price' => 0],
                ],
            ]],
        ]);
        $api->respond('/v1/carts/cart-1', [
            'token' => 'cart-1',
            'status' => 'inProgress',
            'currencyCode' => 'PEN',
            'email' => 'ana@example.com',
            'shippingAddress' => ['address1' => 'Av. Larco 123', 'district' => 'Miraflores', 'province' => 'Lima'],
            'items' => [[
                'id' => 'line-1',
                'productHandle' => 'reloj-minimalista',
                'title' => 'Reloj minimalista',
                'variantLabel' => null,
                'thumbnail' => null,
                'quantity' => 1,
                'unitPrice' => 154,
                'requiresShipping' => true,
            ]],
            'shippingMethods' => [[
                'name' => 'Estándar',
                'sellerId' => null,
                'shippingProfileId' => null,
                'shippingMethodId' => 'standard',
                'rateId' => null,
                'target' => 'automatic',
                'targetId' => null,
                'serviceCode' => null,
            ]],
            'promotions' => [['name' => 'Envío gratis', 'code' => null, 'amount' => 15, 'target' => 'shipping']],
            'totals' => ['subtotal' => 154, 'discountTotal' => 15, 'shippingOriginalTotal' => 15, 'shippingTotal' => 0, 'taxTotal' => 0, 'warrantyTotal' => 0, 'total' => 154],
        ]);

        return $client;
    }
}
