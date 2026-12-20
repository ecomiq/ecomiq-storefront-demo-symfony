<?php

namespace App\Shop;

final class Summary
{
    public static function from(array $cart, Money $money): array
    {
        $totals = $cart['totals'];

        return [
            'lines' => array_map(fn (array $item): array => [
                'image' => $item['thumbnail'] ?? null,
                'quantity' => $item['quantity'],
                'title' => $item['title'],
                'variant' => Format::variant($item['title'], $item['variantLabel'] ?? null),
                'total' => $money->format($item['unitPrice'] * $item['quantity']),
            ], $cart['items']),
            'subtotal' => $money->format($totals['subtotal']),
            'shipping' => [] === ($cart['shippingMethods'] ?? []) ? 'Por calcular' : $money->orFree($totals['shippingTotal']),
            'shippingPromotions' => self::shippingPromotions($cart, $money),
            'discount' => $money->discount(self::itemsDiscount($totals)),
            'tax' => $money->tax($totals['taxTotal'] ?? 0),
            'total' => $money->format($totals['total']),
            'currency' => $cart['currencyCode'],
        ];
    }

    public static function itemsDiscount(array $totals): float
    {
        return round($totals['discountTotal'] - ($totals['shippingOriginalTotal'] - $totals['shippingTotal']), 2);
    }

    public static function shippingPromotions(array $cart, Money $money): array
    {
        $promotions = array_filter(
            $cart['promotions'] ?? [],
            fn (array $promotion): bool => 'shipping' === $promotion['target'] && $promotion['amount'] > 0,
        );

        return array_values(array_map(
            fn (array $promotion): array => ['name' => $promotion['name'], 'amount' => $money->format(-$promotion['amount'])],
            $promotions,
        ));
    }
}
