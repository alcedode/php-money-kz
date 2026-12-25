# php-money-kz (Português)

Biblioteca PHP independente (sem dependência do Laravel) para operações monetárias exactas sem `float`, com suporte nativo ao Kwanza angolano (`AOA` / `Kz`).

> [English Documentation](README.md)

## Instalação

```bash
composer require alcedode/php-money-kz
```

## Exemplo Rápido

```php
use Alcedo\Money\Money;

$price = Money::fromDecimal('26500.00', 'AOA');
$tax = Money::fromDecimal('3975.00', 'AOA');
$total = $price->add($tax);

echo $total->format(); // 30 475,00 Kz
```

## Garantias Técnicas

- Zero utilização de `float` na representação interna ou cálculos (`bcmath` + strings exactas).
- Detecção explícita de overflow (`ArithmeticOverflowException`) e prevenção de perda silenciosa de precisão.
- Bloqueio automático de operações entre moedas incompatíveis (`CurrencyMismatchException`).
- 6 modos de arredondamento (`HALF_UP`, `HALF_DOWN`, `HALF_EVEN`, `CEILING`, `FLOOR`, `TRUNCATE`).

## Testes

```bash
composer test
composer analyse
composer format:test
```

## Licença

Licença MIT. Consulte [LICENSE](LICENSE).
