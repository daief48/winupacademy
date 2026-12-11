<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_format_drops_zero_decimals_and_keeps_real_ones(): void
    {
        $this->assertSame('৳2,500', Money::format('2500.00'));
        $this->assertSame('৳1,234.50', Money::format(1234.5));
        $this->assertSame('৳0', Money::format(null));
    }

    public function test_paisa_round_trip_is_exact(): void
    {
        $this->assertSame(1999, Money::toPaisa('19.99'));
        $this->assertSame('19.99', Money::fromPaisa(1999));
        $this->assertSame(30, Money::toPaisa(0.1 + 0.2));
    }
}
