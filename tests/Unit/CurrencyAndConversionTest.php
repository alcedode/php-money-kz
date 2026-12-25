<?php

declare(strict_types=1);

namespace Alcedo\Money\Tests\Unit;

use Alcedo\Money\Currency;
use Alcedo\Money\CurrencyConverter;
use Alcedo\Money\Exceptions\ExchangeRateNotFoundException;
use Alcedo\Money\Exceptions\InvalidAmountException;
use Alcedo\Money\Exceptions\InvalidCurrencyException;
use Alcedo\Money\InMemoryExchangeRateProvider;
use Alcedo\Money\Money;
use Alcedo\Money\RoundingMode;
use PHPUnit\Framework\TestCase;

final class CurrencyAndConversionTest extends TestCase
{
    public function test_converts_between_currencies_with_exact_decimal_rates(): void
    {
        $provider = new InMemoryExchangeRateProvider([
            'USD/AOA' => '912.50',
            'AOA/USD' => '0.001095890411',
            'AOA/JPY' => '0.168',
        ]);

        $converter = new CurrencyConverter($provider);

        $usd = Money::fromDecimal('100.00', 'USD');
        $aoa = $converter->convert($usd, 'AOA');

        $this->assertSame('AOA', $aoa->currency()->code);
        $this->assertSame('91250.00', $aoa->toDecimal());
        $this->assertSame('91 250,00 Kz', $aoa->format());

        // Zero-decimal currency (JPY)
        $jpy = $converter->convert(Money::fromDecimal('1000.00', 'AOA'), 'JPY', RoundingMode::HALF_UP);
        $this->assertSame('168', $jpy->toDecimal());
        $this->assertSame('¥168', $jpy->format());

        // Same currency returns equivalent Money without querying provider
        $same = $converter->convert($usd, 'USD');
        $this->assertTrue($usd->equals($same));
    }

    public function test_throws_when_rate_is_missing(): void
    {
        $converter = new CurrencyConverter(new InMemoryExchangeRateProvider());

        $this->expectException(ExchangeRateNotFoundException::class);
        $converter->convert(Money::fromDecimal('100.00', 'AOA'), 'EUR');
    }

    public function test_rejects_non_positive_exchange_rate(): void
    {
        $provider = new InMemoryExchangeRateProvider();

        $this->expectException(InvalidAmountException::class);
        $provider->setRate('USD', 'AOA', '0');
    }

    public function test_rejects_invalid_currency_code(): void
    {
        $this->expectException(InvalidCurrencyException::class);
        Currency::of('KWANZA');
    }
}
