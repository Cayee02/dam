<?php

namespace Tests\Unit;

use App\Support\Quantity;
use Brick\Math\BigDecimal;
use PHPUnit\Framework\TestCase;

class QuantityFormatterTest extends TestCase
{
    public function test_strips_trailing_decimal_zeros(): void
    {
        $this->assertSame('1', Quantity::format('1.0000'));
        $this->assertSame('22', Quantity::format('22.0000'));
        $this->assertSame('100', Quantity::format('100.0000'));
        $this->assertSame('2.5', Quantity::format('2.5000'));
        $this->assertSame('0.125', Quantity::format('0.1250'));
        $this->assertSame('-3.5', Quantity::format('-3.5000'));
    }

    public function test_accepts_integers_big_decimals_and_empty_values(): void
    {
        $this->assertSame('7', Quantity::format(7));
        $this->assertSame('4.25', Quantity::format(BigDecimal::of('4.2500')));
        $this->assertSame('0', Quantity::format(null));
        $this->assertSame('0', Quantity::format(''));
    }
}
