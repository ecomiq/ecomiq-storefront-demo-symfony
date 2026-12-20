<?php

namespace App\Tests\Unit;

use App\Shop\Money;
use App\Shop\Summary;
use PHPUnit\Framework\TestCase;

final class SummaryTest extends TestCase
{
    public function testShowsTheShippingPromotionUnderShippingAndNotInTheDiscounts(): void
    {
        $summary = Summary::from([
            'currencyCode' => 'PEN',
            'items' => [],
            'shippingMethods' => [['name' => 'Estándar']],
            'promotions' => [
                ['name' => 'Envío gratis', 'code' => null, 'amount' => 15, 'target' => 'shipping'],
                ['name' => '10% en relojes', 'code' => null, 'amount' => 15.4, 'target' => 'items'],
            ],
            'totals' => ['subtotal' => 154, 'discountTotal' => 30.4, 'shippingOriginalTotal' => 15, 'shippingTotal' => 0, 'taxTotal' => 0, 'warrantyTotal' => 0, 'total' => 138.6],
        ], new Money('PEN', 'PE'));

        $this->assertSame("-S/\u{a0}15.40", $summary['discount']);
        $this->assertSame('Gratis', $summary['shipping']);
        $this->assertSame([['name' => 'Envío gratis', 'amount' => "-S/\u{a0}15.00"]], $summary['shippingPromotions']);
        $this->assertSame("S/\u{a0}138.60", $summary['total']);
    }

    public function testLeavesOutTheDiscountsWhenOnlyTheShippingIsFree(): void
    {
        $summary = Summary::from([
            'currencyCode' => 'PEN',
            'items' => [],
            'shippingMethods' => [['name' => 'Estándar']],
            'promotions' => [['name' => 'Envío gratis', 'code' => null, 'amount' => 15, 'target' => 'shipping']],
            'totals' => ['subtotal' => 154, 'discountTotal' => 15, 'shippingOriginalTotal' => 15, 'shippingTotal' => 0, 'taxTotal' => 0, 'warrantyTotal' => 0, 'total' => 154],
        ], new Money('PEN', 'PE'));

        $this->assertNull($summary['discount']);
        $this->assertSame([['name' => 'Envío gratis', 'amount' => "-S/\u{a0}15.00"]], $summary['shippingPromotions']);
    }
}
