<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\UnitConverter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class UnitConverterTest extends TestCase
{
    public function test_psi_to_kpa_conversion_rounds_to_two_decimals(): void
    {
        $this->assertSame(220.63, UnitConverter::psiToKpa(32.00));
        $this->assertSame(244.76, UnitConverter::psiToKpa(35.50));
        $this->assertSame(689.48, UnitConverter::psiToKpa(100.00));
    }

    public function test_kpa_to_psi_conversion_rounds_to_two_decimals(): void
    {
        $this->assertSame(32.00, UnitConverter::kpaToPsi(220.63));
        $this->assertSame(35.50, UnitConverter::kpaToPsi(244.76));
        $this->assertSame(100.00, UnitConverter::kpaToPsi(689.48));
    }

    public function test_normalize_pressure_returns_both_units(): void
    {
        $fromPsi = UnitConverter::normalizePressure(33.5, 'PSI');
        $this->assertSame(33.5, $fromPsi['pressure_psi']);
        $this->assertSame(230.97, $fromPsi['pressure_kpa']);

        $fromKpa = UnitConverter::normalizePressure(230.97, 'kPa');
        $this->assertSame(33.5, $fromKpa['pressure_psi']);
        $this->assertSame(230.97, $fromKpa['pressure_kpa']);
    }

    public function test_normalize_pressure_throws_on_invalid_unit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UnitConverter::normalizePressure(32, 'BAR');
    }
}
