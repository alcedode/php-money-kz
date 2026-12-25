<?php

declare(strict_types=1);

namespace Alcedo\Money;

use Alcedo\Money\Exceptions\ArithmeticOverflowException;
use Alcedo\Money\Exceptions\CurrencyMismatchException;
use Alcedo\Money\Exceptions\DivisionByZeroException;
use Alcedo\Money\Exceptions\InvalidAmountException;
use JsonSerializable;
use Stringable;

/**
 * Immutable monetary value object backed by exact decimal strings (never float).
 */
final readonly class Money implements JsonSerializable, Stringable
{
    /**
     * @param  numeric-string  $amount
     */
    private function __construct(
        private string $amount,
        private Currency $currency,
    ) {
    }

    /**
     * Create Money from an exact decimal string or integer.
     *
     * If the input has more decimal places than the currency's minor unit and no
     * RoundingMode is provided, an InvalidAmountException is thrown to prevent
     * silent precision loss.
     */
    public static function fromDecimal(
        string|int $amount,
        Currency|string $currency = 'AOA',
        ?RoundingMode $roundingMode = null,
    ): self {
        $resolvedCurrency = Currency::of($currency);
        $canonical = DecimalMath::parse($amount);

        if ($roundingMode === null && DecimalMath::hasExcessPrecision($canonical, $resolvedCurrency->minorUnit)) {
            throw new InvalidAmountException(
                sprintf(
                    'Amount [%s] exceeds precision (%d decimals) for currency %s. Provide an explicit RoundingMode to round.',
                    (string) $amount,
                    $resolvedCurrency->minorUnit,
                    $resolvedCurrency->code,
                )
            );
        }

        $normalized = DecimalMath::round(
            $canonical,
            $resolvedCurrency->minorUnit,
            $roundingMode ?? RoundingMode::HALF_UP,
        );

        return new self($normalized, $resolvedCurrency);
    }

    /**
     * Create Money from integer minor units (e.g. 2650000 centimos = 26500.00 AOA).
     */
    public static function fromMinorUnits(int $minorUnits, Currency|string $currency = 'AOA'): self
    {
        $resolvedCurrency = Currency::of($currency);
        $scale = $resolvedCurrency->minorUnit;

        if ($scale === 0) {
            return new self((string) $minorUnits, $resolvedCurrency);
        }

        $negative = $minorUnits < 0;
        // Avoid PHP_INT_MIN abs() overflow by using string manipulation
        $digits = ltrim((string) $minorUnits, '-');
        $padded = str_pad($digits, $scale + 1, '0', STR_PAD_LEFT);
        $intPart = substr($padded, 0, -$scale);
        $fracPart = substr($padded, -$scale);

        $decimal = DecimalMath::asNumericString(($negative ? '-' : '') . $intPart . '.' . $fracPart);

        return new self($decimal, $resolvedCurrency);
    }

    public static function zero(Currency|string $currency = 'AOA'): self
    {
        return self::fromMinorUnits(0, $currency);
    }

    /**
     * Hydrate a Money instance from a serialized array.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        if (! isset($data['amount'], $data['currency']) || (! is_string($data['amount']) && ! is_int($data['amount'])) || ! is_string($data['currency'])) {
            throw new InvalidAmountException('Array must contain string/int "amount" and string "currency" keys.');
        }

        $currency = Currency::of($data['currency']);
        if (isset($data['minor_unit']) && is_int($data['minor_unit'])) {
            $currency = $currency->withMinorUnit($data['minor_unit']);
        }

        return self::fromDecimal($data['amount'], $currency);
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    /**
     * @return numeric-string
     */
    public function toDecimal(): string
    {
        return $this->amount;
    }

    /**
     * Convert to integer minor units, throwing ArithmeticOverflowException if outside PHP_INT bounds.
     */
    public function toMinorUnits(): int
    {
        $raw = str_replace('.', '', $this->amount);
        $negative = str_starts_with($raw, '-');
        $digits = ltrim(ltrim($raw, '-'), '0');
        if ($digits === '') {
            return 0;
        }

        /** @var numeric-string $signed */
        $signed = $negative ? '-' . $digits : $digits;

        if (bccomp($signed, (string) PHP_INT_MAX, 0) > 0 || bccomp($signed, (string) PHP_INT_MIN, 0) < 0) {
            throw new ArithmeticOverflowException("Amount [{$this->amount} {$this->currency->code}] overflows integer minor units.");
        }

        return (int) $signed;
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);
        $sum = bcadd($this->amount, $other->amount, $this->currency->minorUnit);

        return self::fromDecimal($sum, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);
        $diff = bcsub($this->amount, $other->amount, $this->currency->minorUnit);

        return self::fromDecimal($diff, $this->currency);
    }

    public function multiply(string|int $multiplier, RoundingMode $roundingMode = RoundingMode::HALF_UP): self
    {
        $parsedMultiplier = DecimalMath::parse($multiplier);
        $extraScale = $this->currency->minorUnit + $this->decimalPlaces($parsedMultiplier) + 4;
        $product = bcmul($this->amount, $parsedMultiplier, $extraScale);
        $rounded = DecimalMath::round($product, $this->currency->minorUnit, $roundingMode);

        return new self($rounded, $this->currency);
    }

    public function divide(string|int $divisor, RoundingMode $roundingMode = RoundingMode::HALF_UP): self
    {
        $parsedDivisor = DecimalMath::parse($divisor);

        if (bccomp($parsedDivisor, '0', 18) === 0) {
            throw new DivisionByZeroException('Cannot divide monetary amount by zero.');
        }

        $extraScale = $this->currency->minorUnit + 12;
        $quotient = bcdiv($this->amount, $parsedDivisor, $extraScale);
        $rounded = DecimalMath::round($quotient, $this->currency->minorUnit, $roundingMode);

        return new self($rounded, $this->currency);
    }

    /**
     * Allocate this amount proportionally across integer ratios without losing a single minor unit.
     *
     * @param  list<int>  $ratios
     * @return list<self>
     */
    public function allocate(array $ratios): array
    {
        if ($ratios === []) {
            throw new InvalidAmountException('Allocation ratios cannot be empty.');
        }

        $totalRatio = 0;
        foreach ($ratios as $ratio) {
            if ($ratio < 0) {
                throw new InvalidAmountException('Allocation ratios must be non-negative integers.');
            }
            $totalRatio += $ratio;
        }

        if ($totalRatio <= 0) {
            throw new InvalidAmountException('Sum of allocation ratios must be greater than zero.');
        }

        $totalMinor = $this->toMinorUnitsString();
        $remainder = $totalMinor;
        $shares = [];
        $totalRatioStr = (string) $totalRatio;

        foreach ($ratios as $ratio) {
            $share = bcdiv(bcmul($totalMinor, (string) $ratio, 0), $totalRatioStr, 0);
            $shares[] = $share;
            $remainder = bcsub($remainder, $share, 0);
        }

        $step = bccomp($remainder, '0', 0) >= 0 ? '1' : '-1';
        $count = count($shares);
        $index = 0;

        while (bccomp($remainder, '0', 0) !== 0) {
            if ($ratios[$index % $count] > 0) {
                $shares[$index % $count] = bcadd($shares[$index % $count], $step, 0);
                $remainder = bcsub($remainder, $step, 0);
            }
            $index++;
        }

        return array_values(array_map(
            fn (string $minorStr): self => $this->fromMinorUnitsString($minorStr),
            $shares,
        ));
    }

    public function abs(): self
    {
        if (! str_starts_with($this->amount, '-')) {
            return $this;
        }

        /** @var numeric-string $positive */
        $positive = substr($this->amount, 1);

        return new self($positive, $this->currency);
    }

    public function negate(): self
    {
        if ($this->isZero()) {
            return $this;
        }

        /** @var numeric-string $negated */
        $negated = str_starts_with($this->amount, '-')
            ? substr($this->amount, 1)
            : '-' . $this->amount;

        return new self($negated, $this->currency);
    }

    public function compare(self $other): int
    {
        $this->assertSameCurrency($other);

        return bccomp($this->amount, $other->amount, $this->currency->minorUnit);
    }

    public function equals(self $other): bool
    {
        return $this->currency->equals($other->currency)
            && bccomp($this->amount, $other->amount, $this->currency->minorUnit) === 0;
    }

    public function greaterThan(self $other): bool
    {
        return $this->compare($other) > 0;
    }

    public function greaterThanOrEqual(self $other): bool
    {
        return $this->compare($other) >= 0;
    }

    public function lessThan(self $other): bool
    {
        return $this->compare($other) < 0;
    }

    public function lessThanOrEqual(self $other): bool
    {
        return $this->compare($other) <= 0;
    }

    public function isZero(): bool
    {
        return bccomp($this->amount, '0', $this->currency->minorUnit) === 0;
    }

    public function isPositive(): bool
    {
        return bccomp($this->amount, '0', $this->currency->minorUnit) > 0;
    }

    public function isNegative(): bool
    {
        return bccomp($this->amount, '0', $this->currency->minorUnit) < 0;
    }

    public function format(bool $includeSymbol = true): string
    {
        $negative = str_starts_with($this->amount, '-');
        $unsigned = $negative ? substr($this->amount, 1) : $this->amount;

        $parts = explode('.', $unsigned, 2);
        $intPart = $parts[0];
        $fracPart = $parts[1] ?? '';

        $groupedInt = strlen($intPart) > 3 && $this->currency->thousandsSeparator !== ''
            ? strrev(implode($this->currency->thousandsSeparator, str_split(strrev($intPart), 3)))
            : $intPart;

        $number = $this->currency->minorUnit > 0
            ? $groupedInt . $this->currency->decimalSeparator . $fracPart
            : $groupedInt;

        $sign = $negative ? '-' : '';

        if (! $includeSymbol || $this->currency->symbol === '') {
            return $sign . $number;
        }

        $gap = $this->currency->spaceBetweenSymbol ? ' ' : '';

        if ($this->currency->symbolPosition === 'before') {
            return $sign . $this->currency->symbol . $gap . $number;
        }

        return $sign . $number . $gap . $this->currency->symbol;
    }

    /**
     * @return array{amount: string, currency: string, minor_unit: int, formatted: string}
     */
    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency->code,
            'minor_unit' => $this->currency->minorUnit,
            'formatted' => $this->format(),
        ];
    }

    /**
     * @return array{amount: string, currency: string, minor_unit: int, formatted: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function toJson(int $flags = 0): string
    {
        return json_encode($this->jsonSerialize(), $flags | JSON_THROW_ON_ERROR);
    }

    public function __toString(): string
    {
        return $this->format();
    }

    private function assertSameCurrency(self $other): void
    {
        if (! $this->currency->equals($other->currency)) {
            throw new CurrencyMismatchException(
                sprintf('Cannot operate on mismatched currencies [%s] and [%s].', $this->currency->code, $other->currency->code)
            );
        }
    }

    private function decimalPlaces(string $decimal): int
    {
        $pos = strpos($decimal, '.');

        return $pos === false ? 0 : strlen($decimal) - $pos - 1;
    }

    /**
     * @return numeric-string
     */
    private function toMinorUnitsString(): string
    {
        $raw = str_replace('.', '', $this->amount);
        $negative = str_starts_with($raw, '-');
        $digits = ltrim(ltrim($raw, '-'), '0');
        if ($digits === '') {
            return '0';
        }

        /** @var numeric-string $result */
        $result = $negative ? '-' . $digits : $digits;

        return $result;
    }

    /**
     * @param  numeric-string  $minorStr
     */
    private function fromMinorUnitsString(string $minorStr): self
    {
        $scale = $this->currency->minorUnit;

        if ($scale === 0) {
            return new self($minorStr, $this->currency);
        }

        $negative = str_starts_with($minorStr, '-');
        $digits = ltrim($minorStr, '-');
        $padded = str_pad($digits, $scale + 1, '0', STR_PAD_LEFT);
        $intPart = substr($padded, 0, -$scale);
        $fracPart = substr($padded, -$scale);
        $isZero = trim($digits, '0') === '';

        $decimal = DecimalMath::asNumericString(($negative && ! $isZero ? '-' : '') . $intPart . '.' . $fracPart);

        return new self($decimal, $this->currency);
    }
}
