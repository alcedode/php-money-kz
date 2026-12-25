<?php

declare(strict_types=1);

namespace Alcedo\Money\Tests\Unit;

use Alcedo\Money\Money;
use PHPUnit\Framework\TestCase;

final class SerializationAndFormattingTest extends TestCase
{
    public function test_formats_multiple_currencies(): void
    {
        $this->assertSame('30 475,00 Kz', Money::fromDecimal('30475.00', 'AOA')->format());
        $this->assertSame('30 475,00', Money::fromDecimal('30475.00', 'AOA')->format(includeSymbol: false));
        $this->assertSame('$1,250.50', Money::fromDecimal('1250.50', 'USD')->format());
        $this->assertSame('1 250,50 €', Money::fromDecimal('1250.50', 'EUR')->format());
        $this->assertSame('-500,00 Kz', Money::fromDecimal('-500.00', 'AOA')->format());
    }

    public function test_json_serialization_and_hydration_roundtrip(): void
    {
        $money = Money::fromDecimal('26500.00', 'AOA');
        $json = $money->toJson();

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('26500.00', $decoded['amount']);
        $this->assertSame('AOA', $decoded['currency']);
        $this->assertSame(2, $decoded['minor_unit']);
        $this->assertSame('26 500,00 Kz', $decoded['formatted']);

        $hydrated = Money::fromArray($decoded);
        $this->assertTrue($money->equals($hydrated));
    }
}
