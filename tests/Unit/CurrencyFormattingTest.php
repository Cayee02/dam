<?php

namespace Tests\Unit;

use App\Enums\Currency;
use PHPUnit\Framework\TestCase;

class CurrencyFormattingTest extends TestCase
{
    public function test_formats_guaranies_without_decimals(): void
    {
        $this->assertSame('Gs. 1.234.567', Currency::PYG->format('1234567', 'es'));
        $this->assertSame('Gs. 1.234.567', Currency::PYG->format('1234567', 'en'));
        $this->assertSame(0, Currency::PYG->decimals());
    }

    public function test_uses_fixed_separators_regardless_of_interface_language(): void
    {
        $this->assertSame('$ 1.234,50', Currency::USD->format('1234.5', 'en'));
        $this->assertSame('$ 1.234,50', Currency::USD->format('1234.5', 'es'));
        $this->assertSame('R$ 1.234,50', Currency::BRL->format('1234.5', 'pt-BR'));
        $this->assertSame('$ 1,00', Currency::USD->format('1'));
        $this->assertSame('R$ 1,00', Currency::BRL->format('1'));
    }

    public function test_rounds_decimal_amounts_with_half_up(): void
    {
        $this->assertSame('$ 10,51', Currency::USD->format('10.505', 'en'));
    }

    public function test_keeps_negative_amounts_clear(): void
    {
        $this->assertSame('-Gs. 1.500', Currency::PYG->format('-1500', 'es'));
    }
}
