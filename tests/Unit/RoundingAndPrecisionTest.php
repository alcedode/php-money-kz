<?php

declare(strict_types=1);

namespace Alcedo\Money\Tests\Unit;

use Alcedo\Money\Money;
use Alcedo\Money\RoundingMode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RoundingAndPrecisionTest extends TestCase
{
    #[DataProvider('roundingProvider')]
    public function test_rounding_modes_are_mathematically_exact(
        string $input,
        RoundingMode $mode,
        string $expected,
    ): void {
        $money = Money::fromDecimal($input, 'AOA', $mode);

        $this->assertSame($expected, $money->toDecimal());
    }

    /**
     * @return array<string, array{0: string, 1: RoundingMode, 2: string}>
     */
    public static function roundingProvider(): array
    {
        return [
            'half_up positive half' => ['10.005', RoundingMode::HALF_UP, '10.01'],
            'half_up negative half' => ['-10.005', RoundingMode::HALF_UP, '-10.01'],
            'half_down positive half' => ['10.005', RoundingMode::HALF_DOWN, '10.00'],
            'half_down above half' => ['10.0051', RoundingMode::HALF_DOWN, '10.01'],
            'half_even to even down' => ['10.005', RoundingMode::HALF_EVEN, '10.00'],
            'half_even to even up' => ['10.015', RoundingMode::HALF_EVEN, '10.02'],
            'half_even negative to even' => ['-10.015', RoundingMode::HALF_EVEN, '-10.02'],
            'ceiling positive' => ['10.001', RoundingMode::CEILING, '10.01'],
            'ceiling negative' => ['-10.009', RoundingMode::CEILING, '-10.00'],
            'floor positive' => ['10.009', RoundingMode::FLOOR, '10.00'],
            'floor negative' => ['-10.001', RoundingMode::FLOOR, '-10.01'],
            'truncate positive' => ['10.009', RoundingMode::TRUNCATE, '10.00'],
            'truncate negative' => ['-10.009', RoundingMode::TRUNCATE, '-10.00'],
            'carry across integer boundary' => ['99.999', RoundingMode::HALF_UP, '100.00'],
            'negative zero normalized' => ['-0.001', RoundingMode::TRUNCATE, '0.00'],
        ];
    }

    public function test_minor_units_boundary_roundtrip(): void
    {
        $max = Money::fromMinorUnits(PHP_INT_MAX, 'AOA');
        $min = Money::fromMinorUnits(PHP_INT_MIN, 'AOA');

        $this->assertSame(PHP_INT_MAX, $max->toMinorUnits());
        $this->assertSame(PHP_INT_MIN, $min->toMinorUnits());
    }
}
