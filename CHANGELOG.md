# Changelog

All notable changes to `alcedode/php-money-kz` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-12-25

### Added
- Immutable `Money` value object backed by exact decimal strings and `bcmath` (zero floats).
- `Currency` value object with built-in ISO 4217 presets including `AOA` (Kwanza / `Kz`), `USD`, `EUR`, `GBP`, `ZAR`, `BRL`, `JPY`, plus configurable minor units.
- `RoundingMode` enum (`HALF_UP`, `HALF_DOWN`, `HALF_EVEN`, `CEILING`, `FLOOR`, `TRUNCATE`).
- Exact arithmetic (`add`, `subtract`, `multiply`, `divide`, `allocate`, `abs`, `negate`) and comparisons.
- Overflow bounds detection (`ArithmeticOverflowException`) and strict precision-loss prevention.
- `CurrencyConverter`, `ExchangeRate`, `ExchangeRateProviderInterface`, and `InMemoryExchangeRateProvider`.
- Safe JSON serialization and `Money::fromArray()` hydration.
