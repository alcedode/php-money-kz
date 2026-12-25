# Architecture & Decimal Representation

## Internal Representation

`Money` stores an immutable, normalized base-10 decimal string (`string $amount`) paired with a `Currency` value object. All arithmetic operations use PHP's `ext-bcmath` and string-based rounding (`DecimalMath`), ensuring IEEE 754 floating-point numbers are never used internally.

## Currency Decimal Representation

- `AOA` (Angolan Kwanza): 2 decimal places (`cêntimos`), symbol `Kz`, decimal separator `,`, thousands separator ` ` (space), symbol placed after the amount (`30 475,00 Kz`).
- `USD`, `EUR`, `GBP`, `ZAR`, `BRL`: 2 decimal places.
- `JPY`: 0 decimal places.
- Custom precision: call `Currency::of('AOA')->withMinorUnit(4)` when intermediate accounting calculations require higher precision.

## Safety Guarantees & Limitations

- **No silent precision loss**: Passing `'10.123'` to `Money::fromDecimal()` for a 2-decimal currency throws `InvalidAmountException` unless a `RoundingMode` is explicitly specified.
- **Overflow protection**: Integer precision is capped at 28 digits (`DecimalMath::MAX_INTEGER_DIGITS`) to prevent memory exhaustion; `toMinorUnits()` explicitly validates `PHP_INT_MIN..PHP_INT_MAX` bounds.
- **Exchange rates**: `CurrencyConverter` requires an injected `ExchangeRateProviderInterface`; this library does not fetch live market rates automatically.
