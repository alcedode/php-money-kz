<?php

declare(strict_types=1);

namespace Alcedo\Money;

use Alcedo\Money\Exceptions\InvalidAmountException;

final readonly class ExchangeRate
{
    /** @var numeric-string */
    public string $rate;

    public function __construct(
        public Currency $baseCurrency,
        public Currency $quoteCurrency,
        string $rate,
    ) {
        $parsed = DecimalMath::parse($rate);

        if (bccomp($parsed, '0', 18) <= 0) {
            throw new InvalidAmountException("Exchange rate must be strictly positive; got [{$rate}].");
        }

        $this->rate = $parsed;
    }
}
