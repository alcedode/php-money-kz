<?php

declare(strict_types=1);

namespace Alcedo\Money\Tests\Unit;

use Alcedo\Money\Currency;
use Alcedo\Money\Exceptions\ArithmeticOverflowException;
use Alcedo\Money\Exceptions\CurrencyMismatchException;
use Alcedo\Money\Exceptions\DivisionByZeroException;
use Alcedo\Money\Exceptions\InvalidAmountException;
use Alcedo\Money\Money;
use Alcedo\Money\RoundingMode;
use PHPUnit\Framework\TestCase;

final class MoneyArithmeticTest extends TestCase
{
    public function test_exact_kwanza_addition_and_formatting_example(): void
    {
        $price = Money::fromDecimal('26500.00', 'AOA');
        $tax = Money::fromDecimal('3975.00', 'AOA');
        $total = $price->add($tax);

        $this->assertSame('30475.00', $total->toDecimal());
        $this->assertSame('30 475,00 Kz', $total->format());
        // Verify immutability
        $this->assertSame('26500.00', $price->toDecimal());
    }

    public function test_avoids_classic_floating_point_bugs(): void
    {
        $a = Money::fromDecimal('0.10', 'AOA');
        $b = Money::fromDecimal('0.20', 'AOA');
        $sum = $a->add($b);

        $this->assertSame('0.30', $sum->toDecimal());
        $this->assertTrue($sum->equals(Money::fromDecimal('0.30', 'AOA')));

        // 19.99 * 100 = 1999.00 (no 1998.9999999999998)
        $unit = Money::fromDecimal('19.99', 'AOA');
        $this->assertSame('1999.00', $unit->multiply('100')->toDecimal());
    }

    public function test_subtraction_negation_and_abs(): void
    {
        $a = Money::fromDecimal('100.00', 'AOA');
        $b = Money::fromDecimal('150.75', 'AOA');
        $diff = $a->subtract($b);

        $this->assertSame('-50.75', $diff->toDecimal());
        $this->assertTrue($diff->isNegative());
        $this->assertFalse($diff->isPositive());
        $this->assertSame('50.75', $diff->abs()->toDecimal());
        $this->assertSame('50.75', $diff->negate()->toDecimal());
        $this->assertSame('0.00', Money::zero('AOA')->negate()->toDecimal());
    }

    public function test_multiplication_and_division(): void
    {
        $amount = Money::fromDecimal('100.00', 'AOA');

        $this->assertSame('114.00', $amount->multiply('1.14')->toDecimal());
        $this->assertSame('33.33', $amount->divide('3', RoundingMode::HALF_UP)->toDecimal());
        $this->assertSame('33.34', $amount->divide('3', RoundingMode::CEILING)->toDecimal());
    }

    public function test_allocation_preserves_every_centimo(): void
    {
        $total = Money::fromDecimal('100.00', 'AOA');
        $shares = $total->allocate([1, 1, 1]);

        $this->assertCount(3, $shares);
        $this->assertSame('33.34', $shares[0]->toDecimal());
        $this->assertSame('33.33', $shares[1]->toDecimal());
        $this->assertSame('33.33', $shares[2]->toDecimal());

        $recombined = $shares[0]->add($shares[1])->add($shares[2]);
        $this->assertTrue($total->equals($recombined));
    }

    public function test_comparisons(): void
    {
        $low = Money::fromDecimal('100.00', 'AOA');
        $high = Money::fromDecimal('200.00', 'AOA');
        $same = Money::fromMinorUnits(10000, 'AOA');

        $this->assertTrue($low->equals($same));
        $this->assertTrue($low->lessThan($high));
        $this->assertTrue($low->lessThanOrEqual($same));
        $this->assertTrue($high->greaterThan($low));
        $this->assertTrue($high->greaterThanOrEqual($high));
        $this->assertSame(-1, $low->compare($high));
        $this->assertSame(0, $low->compare($same));
        $this->assertSame(1, $high->compare($low));
    }

    public function test_rejects_mismatched_currencies(): void
    {
        $aoa = Money::fromDecimal('100.00', 'AOA');
        $usd = Money::fromDecimal('100.00', 'USD');

        $this->assertFalse($aoa->equals($usd));

        $this->expectException(CurrencyMismatchException::class);
        $aoa->add($usd);
    }

    public function test_rejects_division_by_zero(): void
    {
        $aoa = Money::fromDecimal('100.00', 'AOA');

        $this->expectException(DivisionByZeroException::class);
        $aoa->divide('0.00');
    }

    public function test_detects_overflow_on_extreme_values_and_minor_units(): void
    {
        $huge = Money::fromDecimal('99999999999999999999.99', 'AOA');
        $this->assertSame('99999999999999999999.99', $huge->toDecimal());

        $this->expectException(ArithmeticOverflowException::class);
        $huge->toMinorUnits();
    }

    public function test_detects_max_digits_overflow(): void
    {
        $this->expectException(ArithmeticOverflowException::class);
        Money::fromDecimal(str_repeat('9', 29) . '.00', 'AOA');
    }

    public function test_rejects_silent_precision_loss_without_explicit_rounding(): void
    {
        $this->expectException(InvalidAmountException::class);
        Money::fromDecimal('10.123', 'AOA');
    }

    public function test_supports_custom_decimal_precision_currency(): void
    {
        $aoa4 = Currency::AOA()->withMinorUnit(4);
        $a = Money::fromDecimal('10.1234', $aoa4);
        $b = Money::fromDecimal('0.0006', $aoa4);

        $this->assertSame('10.1240', $a->add($b)->toDecimal());
    }
}
