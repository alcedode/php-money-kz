<?php

declare(strict_types=1);

namespace Alcedo\Money;

use Alcedo\Money\Contracts\ExchangeRateProviderInterface;

final readonly class CurrencyConverter
{
    public function __construct(
        private ExchangeRateProviderInterface $rateProvider,
    ) {
    }

    public function convert(
        Money $money,
        Currency|string $targetCurrency,
        RoundingMode $roundingMode = RoundingMode::HALF_UP,
    ): Money {
        $target = Currency::of($targetCurrency);

        if ($money->currency()->equals($target)) {
            return $money;
        }

        $exchangeRate = $this->rateProvider->getRate($money->currency(), $target);
        $scale = max($money->currency()->minorUnit, $target->minorUnit) + 12;
        $rawConverted = bcmul($money->toDecimal(), $exchangeRate->rate, $scale);
        $rounded = DecimalMath::round($rawConverted, $target->minorUnit, $roundingMode);

        return Money::fromDecimal($rounded, $target);
    }
}
