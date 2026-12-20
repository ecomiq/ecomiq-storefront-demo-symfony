<?php

namespace App\Tests\Unit;

use App\Shop\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testFormatsSolesWithCents(): void
    {
        $this->assertSame("S/\u{a0}1,234.50", (new Money('PEN', 'PE'))->format(1234.5));
    }

    public function testFormatsColombianPesosWithoutCents(): void
    {
        $this->assertSame("\$\u{a0}52.940", (new Money('COP', 'CO'))->format(52940));
    }

    public function testFormatsDiscountsAsNegative(): void
    {
        $this->assertSame("-S/\u{a0}15.80", (new Money('PEN', 'PE'))->format(-15.8));
    }

    public function testStrikesThePriceOfARateLoweredByAPromotion(): void
    {
        $this->assertSame(['price' => 'Gratis', 'original' => "S/\u{a0}15.00"], (new Money('PEN', 'PE'))->rate(15, 0));
        $this->assertSame(['price' => "S/\u{a0}10.00", 'original' => "S/\u{a0}15.00"], (new Money('PEN', 'PE'))->rate(15, 10));
    }

    public function testShowsThePriceOfARateWithoutPromotion(): void
    {
        $this->assertSame(['price' => "S/\u{a0}15.00", 'original' => null], (new Money('PEN', 'PE'))->rate(15, null));
        $this->assertSame(['price' => 'Gratis', 'original' => null], (new Money('PEN', 'PE'))->rate(0, 0));
    }
}
