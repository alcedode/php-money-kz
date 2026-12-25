<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Alcedo\Money\CurrencyConverter;
use Alcedo\Money\InMemoryExchangeRateProvider;
use Alcedo\Money\Money;

$price = Money::fromDecimal('26500.00', 'AOA');
$tax = Money::fromDecimal('3975.00', 'AOA');
$total = $price->add($tax);

echo $total->format() . PHP_EOL; // 30 475,00 Kz
echo $total->toJson() . PHP_EOL;

$converter = new CurrencyConverter(new InMemoryExchangeRateProvider([
    'USD/AOA' => '912.50',
]));

$invoiceUsd = Money::fromDecimal('100.00', 'USD');
echo $converter->convert($invoiceUsd, 'AOA')->format() . PHP_EOL; // 91 250,00 Kz
