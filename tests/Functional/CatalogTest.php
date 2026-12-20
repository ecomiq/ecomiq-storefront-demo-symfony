<?php

namespace App\Tests\Functional;

use App\Tests\FakeApi;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CatalogTest extends WebTestCase
{
    public function testListsTheProductsOfTheStore(): void
    {
        $client = static::createClient();
        $api = static::getContainer()->get(FakeApi::class);
        $api->respond('/v1/settings', [
            'store' => ['name' => 'Demo', 'currency' => 'PEN', 'countryCode' => 'PE', 'timeZone' => 'America/Lima'],
        ]);
        $api->respond('/v1/products', [
            'products' => [[
                'name' => 'Reloj minimalista',
                'slug' => 'reloj-minimalista',
                'brand' => 'Ecomiq Basics',
                'imageUrl' => null,
                'price' => 154,
                'compareAtPrice' => null,
                'isAvailable' => true,
            ]],
            'totalCount' => 1,
            'totalPages' => 1,
        ]);

        $client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        $this->assertStringContainsString('Reloj minimalista', $html);
        $this->assertStringContainsString('href="/products/reloj-minimalista"', $html);
        $this->assertStringContainsString("S/\u{a0}154.00", $html);
        $this->assertContains([
            'method' => 'GET',
            'url' => 'https://storefront.test/v1/products?page=1&pageSize=24',
            'store' => 'x-Store-Domain: demo',
        ], $api->requests);
    }

    public function testShowsAFriendlyPageWhenTheApiFails(): void
    {
        $client = static::createClient();
        static::getContainer()->get(FakeApi::class)->failAll(500, ['code' => 'Common.Unexpected']);

        $client->request('GET', '/');

        $this->assertResponseStatusCodeSame(502);
        $this->assertStringContainsString('No pudimos cargar la tienda.', (string) $client->getResponse()->getContent());
    }
}
