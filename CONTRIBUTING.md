# Contributing

Contributions are welcome.

```bash
composer install
composer test
composer analyse
composer format:test
```

## Engineering Rules

- PHP 8.2+ with `declare(strict_types=1);` and PSR-12 formatting.
- Never introduce floating-point arithmetic (`float`) into monetary representation or calculations.
- Include mathematical edge-case tests (rounding boundaries, overflow, currency mismatches) with every PR.
- Use [Conventional Commits](https://www.conventionalcommits.org/).
