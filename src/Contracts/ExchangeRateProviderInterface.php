<?php

declare(strict_types=1);

namespace Alcedo\Money\Contracts;

use Alcedo\Money\Currency;
use Alcedo\Money\ExchangeRate;

interface ExchangeRateProviderInterface
{
    /**
     * Resolve the exchange rate from $baseCurrency to $quoteCurrency.
     *
     * @throws \Alcedo\Money\Exceptions\ExchangeRateNotFoundException
     */
    public function getRate(Currency $baseCurrency, Currency $quoteCurrency): ExchangeRate;
}
