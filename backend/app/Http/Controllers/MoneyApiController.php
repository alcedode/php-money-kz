<?php

declare(strict_types=1);

namespace Alcedo\MoneyApi\Http\Controllers;

use Alcedo\Money\CurrencyConverter;
use Alcedo\Money\Exceptions\MoneyException;
use Alcedo\Money\InMemoryExchangeRateProvider;
use Alcedo\Money\Money;
use Alcedo\Money\RoundingMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Laravel REST API integration controller delegating 100% of monetary math
 * to the framework-agnostic alcedode/php-money-kz library.
 */
final class MoneyApiController
{
    public function calculate(Request $request): JsonResponse
    {
        $operation = (string) $request->input('operation', 'add');
        $left = (string) $request->input('left', '0');
        $right = (string) $request->input('right', '0');
        $currency = strtoupper((string) $request->input('currency', 'AOA'));
        $rounding = RoundingMode::tryFrom((string) $request->input('rounding', 'half_up')) ?? RoundingMode::HALF_UP;

        try {
            $a = Money::fromDecimal($left, $currency, $rounding);

            $result = match ($operation) {
                'add' => $a->add(Money::fromDecimal($right, $currency, $rounding)),
                'subtract' => $a->subtract(Money::fromDecimal($right, $currency, $rounding)),
                'multiply' => $a->multiply($right, $rounding),
                'divide' => $a->divide($right, $rounding),
                default => throw new \InvalidArgumentException("Unsupported operation [{$operation}]."),
            };
        } catch (MoneyException|\InvalidArgumentException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 422);
        }

        // Demonstrate exact PHP bcmath vs raw IEEE 754 float for precision comparison
        $floatComparison = match ($operation) {
            'add' => (float) $left + (float) $right,
            'subtract' => (float) $left - (float) $right,
            'multiply' => (float) $left * (float) $right,
            'divide' => (float) $right !== 0.0 ? (float) $left / (float) $right : null,
            default => null,
        };

        return new JsonResponse([
            'operation' => $operation,
            'result' => $result->toArray(),
            'minor_units' => $result->toMinorUnits(),
            'float_comparison' => $floatComparison !== null ? sprintf('%.17g', $floatComparison) : null,
            'rounding' => $rounding->value,
        ], 200);
    }

    public function convert(Request $request): JsonResponse
    {
        $amount = (string) $request->input('amount', '0');
        $from = strtoupper((string) $request->input('from', 'USD'));
        $to = strtoupper((string) $request->input('to', 'AOA'));
        $rate = (string) $request->input('rate', '0');
        $rounding = RoundingMode::tryFrom((string) $request->input('rounding', 'half_up')) ?? RoundingMode::HALF_UP;

        try {
            $provider = new InMemoryExchangeRateProvider(["{$from}/{$to}" => $rate]);
            $converter = new CurrencyConverter($provider);
            $source = Money::fromDecimal($amount, $from, $rounding);
            $converted = $converter->convert($source, $to, $rounding);
        } catch (MoneyException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 422);
        }

        return new JsonResponse([
            'source' => $source->toArray(),
            'converted' => $converted->toArray(),
            'rate' => $rate,
            'rounding' => $rounding->value,
        ], 200);
    }
}
