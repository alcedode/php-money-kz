<?php

declare(strict_types=1);

namespace Alcedo\Money;

use Alcedo\Money\Exceptions\ArithmeticOverflowException;
use Alcedo\Money\Exceptions\InvalidAmountException;

/**
 * Exact decimal arithmetic and rounding engine backed strictly by strings and bcmath.
 * Floating-point numbers are never used internally.
 */
final class DecimalMath
{
    public const MAX_INTEGER_DIGITS = 28;

    /**
     * Validate and normalize a decimal string or integer into canonical signed form (e.g. "-123.45").
     *
     * @return numeric-string
     */
    public static function parse(string|int $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        $trimmed = trim($value);

        if ($trimmed === '' || preg_match('/^[+-]?\d+(?:\.\d+)?$/', $trimmed) !== 1) {
            throw new InvalidAmountException("Invalid decimal amount [{$value}]. Only exact base-10 integers or decimal strings are allowed.");
        }

        $negative = str_starts_with($trimmed, '-');
        $unsigned = ltrim($trimmed, '+-');
        $parts = explode('.', $unsigned, 2);

        $intPart = ltrim($parts[0], '0');
        if ($intPart === '') {
            $intPart = '0';
        }

        self::assertWithinBounds($intPart);

        $fracPart = $parts[1] ?? '';

        if ($intPart === '0' && ($fracPart === '' || trim($fracPart, '0') === '')) {
            return self::asNumericString($fracPart === '' ? '0' : '0.' . $fracPart);
        }

        $sign = $negative ? '-' : '';

        return self::asNumericString($fracPart === '' ? $sign . $intPart : $sign . $intPart . '.' . $fracPart);
    }

    public static function assertWithinBounds(string $unsignedIntegerPart): void
    {
        $digits = ltrim($unsignedIntegerPart, '0');
        if (strlen($digits) > self::MAX_INTEGER_DIGITS) {
            throw new ArithmeticOverflowException(
                sprintf('Monetary amount exceeds maximum supported integer precision of %d digits.', self::MAX_INTEGER_DIGITS)
            );
        }
    }

    /**
     * Round a canonical decimal string to the given scale using the specified RoundingMode.
     *
     * @return numeric-string
     */
    public static function round(string $canonical, int $scale, RoundingMode $mode): string
    {
        $negative = str_starts_with($canonical, '-');
        $unsigned = $negative ? substr($canonical, 1) : $canonical;

        $parts = explode('.', $unsigned, 2);
        $intPart = ltrim($parts[0], '0');
        if ($intPart === '') {
            $intPart = '0';
        }
        $fracPart = $parts[1] ?? '';

        if (strlen($fracPart) <= $scale) {
            $paddedFrac = str_pad($fracPart, $scale, '0', STR_PAD_RIGHT);
            $result = $scale > 0 ? $intPart . '.' . $paddedFrac : $intPart;
            self::assertWithinBounds($intPart);

            return self::applySign($result, $negative);
        }

        $keptFrac = substr($fracPart, 0, $scale);
        $discarded = substr($fracPart, $scale);
        $hasNonZeroDiscarded = trim($discarded, '0') !== '';

        $increment = false;

        if ($hasNonZeroDiscarded) {
            $firstDiscarded = (int) $discarded[0];
            $restDiscarded = substr($discarded, 1);
            $hasMoreAfterFirst = $restDiscarded !== '' && trim($restDiscarded, '0') !== '';
            $isExactlyHalf = $firstDiscarded === 5 && ! $hasMoreAfterFirst;
            $isAboveHalf = $firstDiscarded > 5 || ($firstDiscarded === 5 && $hasMoreAfterFirst);

            $lastKeptDigit = $scale > 0
                ? (int) $keptFrac[$scale - 1]
                : (int) $intPart[strlen($intPart) - 1];

            $increment = match ($mode) {
                RoundingMode::TRUNCATE => false,
                RoundingMode::CEILING => ! $negative,
                RoundingMode::FLOOR => $negative,
                RoundingMode::HALF_UP => $isAboveHalf || $isExactlyHalf,
                RoundingMode::HALF_DOWN => $isAboveHalf,
                RoundingMode::HALF_EVEN => $isAboveHalf || ($isExactlyHalf && ($lastKeptDigit % 2 !== 0)),
            };
        }

        if ($increment) {
            [$intPart, $keptFrac] = self::incrementUnit($intPart, $keptFrac, $scale);
        }

        self::assertWithinBounds($intPart);
        $result = $scale > 0 ? $intPart . '.' . $keptFrac : $intPart;

        return self::applySign($result, $negative);
    }

    /**
     * Check whether a canonical decimal string has non-zero digits beyond $scale.
     */
    public static function hasExcessPrecision(string $canonical, int $scale): bool
    {
        $unsigned = ltrim($canonical, '+-');
        $parts = explode('.', $unsigned, 2);
        $fracPart = $parts[1] ?? '';

        if (strlen($fracPart) <= $scale) {
            return false;
        }

        return trim(substr($fracPart, $scale), '0') !== '';
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function incrementUnit(string $intPart, string $keptFrac, int $scale): array
    {
        $combined = $intPart . $keptFrac;
        $carry = 1;
        $out = '';

        for ($i = strlen($combined) - 1; $i >= 0; $i--) {
            $sum = (int) $combined[$i] + $carry;
            if ($sum >= 10) {
                $out = ($sum - 10) . $out;
                $carry = 1;
            } else {
                $out = $sum . $out;
                $carry = 0;
            }
        }

        if ($carry > 0) {
            $out = '1' . $out;
        }

        if ($scale === 0) {
            return [$out, ''];
        }

        return [
            substr($out, 0, -$scale) ?: '0',
            substr($out, -$scale),
        ];
    }

    /**
     * @return numeric-string
     */
    public static function asNumericString(string $value): string
    {
        if (! is_numeric($value)) {
            throw new InvalidAmountException("Expected numeric string; got [{$value}].");
        }

        return $value;
    }

    /**
     * @return numeric-string
     */
    private static function applySign(string $unsignedResult, bool $negative): string
    {
        if (! $negative) {
            return self::asNumericString($unsignedResult);
        }

        $stripped = str_replace('.', '', $unsignedResult);
        if (trim($stripped, '0') === '') {
            return self::asNumericString($unsignedResult);
        }

        return self::asNumericString('-' . $unsignedResult);
    }
}
