<?php

namespace App\Controller;

use App\Ecomiq\ApiError;
use App\Shop\Format;
use App\Shop\Money;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogController extends ShopController
{
    private const PAGE_SIZE = 24;

    #[Route('/', name: 'catalog', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $search = trim($request->query->getString('q'));
        $page = max(1, (int) $request->query->getString('page', '1'));
        $result = $this->api->products($page, self::PAGE_SIZE, $search);
        $money = $this->shop->money($this->shop->store()['currency']);

        $products = [];
        foreach ($result['products'] as $index => $product) {
            $products[] = [
                'url' => $this->generateUrl('product', ['slug' => $product['slug']]),
                'name' => $product['name'],
                'brand' => Format::orNull($product['brand'] ?? null),
                'image' => $product['imageUrl'] ?? null,
                'price' => $money->format($product['price']),
                'compareAt' => self::compareAt($money, $product['price'], $product['compareAtPrice'] ?? null),
                'soldOut' => !$product['isAvailable'],
                'eager' => $index < 4,
            ];
        }

        $previousUrl = null;
        $nextUrl = null;
        $pages = [];
        $totalPages = $result['totalPages'];
        if ($totalPages > 1) {
            $current = min($page, $totalPages);
            if ($current > 1) {
                $previousUrl = $this->catalogUrl($current - 1, $search);
            }
            if ($current < $totalPages) {
                $nextUrl = $this->catalogUrl($current + 1, $search);
            }
            $pages = $this->pageLinks($current, $totalPages, $search);
        }

        $heading = '' === $search ? 'Productos' : "Resultados para «{$search}»";

        return $this->page('catalog.html.twig', $heading, [
            'heading' => $heading,
            'query' => $search,
            'count' => $result['totalCount'],
            'products' => $products,
            'previousUrl' => $previousUrl,
            'nextUrl' => $nextUrl,
            'pages' => $pages,
        ]);
    }

    #[Route('/products/{slug}', name: 'product', methods: ['GET'])]
    public function show(string $slug, HtmlSanitizerInterface $sanitizer): Response
    {
        try {
            $product = $this->api->product($slug);
        } catch (ApiError $error) {
            if (404 === $error->status) {
                throw $this->createNotFoundException(previous: $error);
            }

            throw $error;
        }

        $money = $this->shop->money($this->shop->store()['currency']);
        $images = array_column($product['images'] ?? [], 'url');
        if ([] === $images && isset($product['imageUrl'])) {
            $images[] = $product['imageUrl'];
        }

        $variants = $product['variants'] ?? [];
        $firstAvailable = array_search(true, array_column($variants, 'isAvailable'), true);
        $choices = [];
        foreach ($variants as $index => $variant) {
            $choices[] = [
                'id' => $variant['id'],
                'label' => self::variantLabel($variant),
                'available' => $variant['isAvailable'],
                'selected' => $index === $firstAvailable,
            ];
        }

        return $this->page('product.html.twig', $product['name'], [
            'name' => $product['name'],
            'slug' => $product['slug'],
            'brand' => Format::orNull($product['brand'] ?? null),
            'images' => $images,
            'price' => $money->format($product['price']),
            'compareAt' => self::compareAt($money, $product['price'], $product['compareAtPrice'] ?? null),
            'variants' => $choices,
            'canBuy' => false !== $firstAvailable,
            'description' => $sanitizer->sanitize($product['description'] ?? ''),
        ]);
    }

    private function pageLinks(int $current, int $total, string $search): array
    {
        $numbers = range(1, $total);
        if ($total > 7) {
            $numbers = array_unique([1, max(1, $current - 1), $current, min($total, $current + 1), $total]);
            sort($numbers);
        }

        $links = [];
        $previous = 0;
        foreach ($numbers as $number) {
            if (0 !== $previous && $number > $previous + 1) {
                $links[] = ['label' => '…', 'url' => null, 'current' => false];
            }
            $links[] = ['label' => (string) $number, 'url' => $this->catalogUrl($number, $search), 'current' => $number === $current];
            $previous = $number;
        }

        return $links;
    }

    private function catalogUrl(int $page, string $search): string
    {
        $query = [];
        if ('' !== $search) {
            $query['q'] = $search;
        }
        if ($page > 1) {
            $query['page'] = $page;
        }

        return $this->generateUrl('catalog', $query);
    }

    private static function variantLabel(array $variant): string
    {
        $values = array_filter(
            array_column($variant['options'] ?? [], 'value'),
            fn (?string $value): bool => null !== $value,
        );

        if ([] !== $values) {
            return implode(' / ', $values);
        }

        return $variant['sku'] ?? 'Única';
    }

    private static function compareAt(Money $money, float $price, ?float $compareAtPrice): ?string
    {
        return null !== $compareAtPrice && $compareAtPrice > $price ? $money->format($compareAtPrice) : null;
    }
}
