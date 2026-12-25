<?php

declare(strict_types=1);

namespace Alcedo\Money;

use Alcedo\Money\Contracts\ExchangeRateProviderInterface;
use Alcedo\Money\Exceptions\ExchangeRateNotFoundException;

final class InMemoryExchangeRateProvider implements ExchangeRateProviderInterface
{
    /** @var array<string, ExchangeRate> */
    private array $rates = [];

    /**
     * @param  array<string, string>  $pairs  Map of "BASE/QUOTE" => "rate" (e.g. "USD/AOA" => "912.50")
     */
    public function __construct(array $pairs = [])
    {
        foreach ($pairs as $pair => $rate) {
            $parts = explode('/', strtoupper(trim($pair)), 2);
            if (count($parts) === 2) {
                $this->setRate($parts[0], $parts[1], $rate);
            }
        }
    }

    public function setRate(Currency|string $base, Currency|string $quote, string $rate): void
    {
        $baseCurrency = Currency::of($base);
        $quoteCurrency = Currency::of($quote);
        $key = $this->key($baseCurrency, $quoteCurrency);

        $this->rates[$key] = new ExchangeRate($baseCurrency, $quoteCurrency, $rate);
    }

    public function getRate(Currency $baseCurrency, Currency $quoteCurrency): ExchangeRate
    {
        $key = $this->key($baseCurrency, $quoteCurrency);

        if (! isset($this->rates[$key])) {
            throw new ExchangeRateNotFoundException(
                sprintf('Exchange rate not found for pair %s/%s.', $baseCurrency->code, $quoteCurrency->code)
            );
        }

        return $this->rates[$key];
    }

    private function key(Currency $base, Currency $quote): string
    {
        return $base->code . '/' . $quote->code;
    }
}
