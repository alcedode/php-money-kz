# php-money-kz

[![Tests](https://github.com/alcedode/php-money-kz/actions/workflows/tests.yml/badge.svg)](https://github.com/alcedode/php-money-kz/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/badge/php-%5E8.2-777BB4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)
[![Latest Release](https://img.shields.io/github/v/release/alcedode/php-money-kz)](https://github.com/alcedode/php-money-kz/releases)

Framework-agnostic PHP library for exact monetary arithmetic without floating-point errors, with first-class support for the Angolan Kwanza (`AOA` / `Kz`).

> [Versão em Português](README.pt.md)

## Problem It Solves

Representing money with PHP `float` causes silent rounding errors (`0.1 + 0.2 !== 0.3`), broken invoice totals, and ledger discrepancies. `alcedode/php-money-kz` provides an immutable `Money` value object backed by exact base-10 strings and `bcmath`, strict currency-mismatch protection, configurable rounding modes, and native Kwanza formatting—with zero framework dependencies.

## Requirements

- PHP `^8.2`
- `ext-bcmath`

## Installation

```bash
composer require alcedode/php-money-kz
```

## Quick Start

```php
use Alcedo\Money\Money;

$price = Money::fromDecimal('26500.00', 'AOA');
$tax = Money::fromDecimal('3975.00', 'AOA');

$total = $price->add($tax);

echo $total->format(); // 30 475,00 Kz
```

## API Reference

- **Construction**: `Money::fromDecimal()`, `Money::fromMinorUnits()`, `Money::zero()`, `Money::fromArray()`
- **Arithmetic**: `add()`, `subtract()`, `multiply()`, `divide()`, `allocate()`, `abs()`, `negate()`
- **Comparisons**: `equals()`, `compare()`, `greaterThan()`, `greaterThanOrEqual()`, `lessThan()`, `lessThanOrEqual()`, `isZero()`, `isPositive()`, `isNegative()`
- **Formatting & Serialization**: `format()`, `toDecimal()`, `toMinorUnits()`, `toArray()`, `toJson()`, `jsonSerialize()`
- **Rounding (`RoundingMode`)**: `HALF_UP`, `HALF_DOWN`, `HALF_EVEN`, `CEILING`, `FLOOR`, `TRUNCATE`
- **Conversion**: `CurrencyConverter`, `ExchangeRate`, `ExchangeRateProviderInterface`, `InMemoryExchangeRateProvider`

## Advanced Examples

### Penny-Exact Allocation (No Lost Cêntimos)

```php
$total = Money::fromDecimal('100.00', 'AOA');
$shares = $total->allocate([1, 1, 1]);
// ['33.34', '33.33', '33.33']
```

### Currency Conversion

```php
use Alcedo\Money\CurrencyConverter;
use Alcedo\Money\InMemoryExchangeRateProvider;
use Alcedo\Money\Money;

$provider = new InMemoryExchangeRateProvider([
    'USD/AOA' => '912.50',
]);

$converter = new CurrencyConverter($provider);
$aoa = $converter->convert(Money::fromDecimal('50.00', 'USD'), 'AOA');
echo $aoa->format(); // 45 625,00 Kz
```

## Configuration

Currencies can be customized per instance via `new Currency(...)` or `Currency::AOA()->withMinorUnit(4)`.

## Error Handling

All exceptions extend `Alcedo\Money\Exceptions\MoneyException`:

- `InvalidAmountException` — malformed decimal string or excess precision without explicit `RoundingMode`.
- `InvalidCurrencyException` — invalid ISO 4217 code or out-of-range minor units.
- `CurrencyMismatchException` — attempting arithmetic or comparison across different currencies.
- `DivisionByZeroException` — dividing by zero.
- `ArithmeticOverflowException` — integer minor-unit overflow or exceeding 28 integer digits.
- `ExchangeRateNotFoundException` — missing currency pair in rate provider.

## Security

- Rejects floats and arbitrary string formats; prevents silent precision loss and huge-digit DoS.
- See [SECURITY.md](SECURITY.md) for reporting vulnerabilities.

## Full-Stack Console (Pure PHP Library + Laravel REST API + Next.js)

The core library in `src/` remains **100% framework-agnostic (zero Laravel dependency)**. In addition, this repository ships:

- `backend/`: Laravel REST API integration (`MoneyApiController` + `routes/api.php`) calling `Alcedo\Money\Money` and `CurrencyConverter` directly (zero financial math in JavaScript).
- `frontend/`: Next.js App Router + React + TypeScript (strict) + Tailwind CSS interactive Monetary Calculator, Precision Comparison, Currency Converter, and Calculation History.

```bash
# Core PHP library tests & static analysis
composer test
composer analyse
composer format:test

# Next.js frontend checks & production build
cd frontend
npm install
npm run typecheck
npm run test
npm run build
```

## Compatibility

- Tested locally on PHP `8.4.28` with `ext-bcmath`.
- CI matrix configured for PHP `8.2`, `8.3`, `8.4`.

## Roadmap

- Optional immutable ledger/money-bag aggregator for multi-currency totals.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT License. See [LICENSE](LICENSE).
