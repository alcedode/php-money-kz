<?php

declare(strict_types=1);

namespace Alcedo\Money;

use Alcedo\Money\Exceptions\InvalidCurrencyException;
use JsonSerializable;
use Stringable;

final readonly class Currency implements JsonSerializable, Stringable
{
    /**
     * Built-in ISO 4217 currency definitions.
     *
     * @var array<string, array{minorUnit: int, symbol: string, decimalSeparator: string, thousandsSeparator: string, symbolPosition: 'before'|'after', spaceBetweenSymbol: bool}>
     */
    private const DEFINITIONS = [
        'AOA' => [
            'minorUnit' => 2,
            'symbol' => 'Kz',
            'decimalSeparator' => ',',
            'thousandsSeparator' => ' ',
            'symbolPosition' => 'after',
            'spaceBetweenSymbol' => true,
        ],
        'USD' => [
            'minorUnit' => 2,
            'symbol' => '$',
            'decimalSeparator' => '.',
            'thousandsSeparator' => ',',
            'symbolPosition' => 'before',
            'spaceBetweenSymbol' => false,
        ],
        'EUR' => [
            'minorUnit' => 2,
            'symbol' => '€',
            'decimalSeparator' => ',',
            'thousandsSeparator' => ' ',
            'symbolPosition' => 'after',
            'spaceBetweenSymbol' => true,
        ],
        'GBP' => [
            'minorUnit' => 2,
            'symbol' => '£',
            'decimalSeparator' => '.',
            'thousandsSeparator' => ',',
            'symbolPosition' => 'before',
            'spaceBetweenSymbol' => false,
        ],
        'ZAR' => [
            'minorUnit' => 2,
            'symbol' => 'R',
            'decimalSeparator' => '.',
            'thousandsSeparator' => ' ',
            'symbolPosition' => 'before',
            'spaceBetweenSymbol' => true,
        ],
        'BRL' => [
            'minorUnit' => 2,
            'symbol' => 'R$',
            'decimalSeparator' => ',',
            'thousandsSeparator' => '.',
            'symbolPosition' => 'before',
            'spaceBetweenSymbol' => true,
        ],
        'JPY' => [
            'minorUnit' => 0,
            'symbol' => '¥',
            'decimalSeparator' => '.',
            'thousandsSeparator' => ',',
            'symbolPosition' => 'before',
            'spaceBetweenSymbol' => false,
        ],
    ];

    /**
     * @param  'before'|'after'  $symbolPosition
     */
    public function __construct(
        public string $code,
        public int $minorUnit = 2,
        public string $symbol = '',
        public string $decimalSeparator = '.',
        public string $thousandsSeparator = ',',
        public string $symbolPosition = 'after',
        public bool $spaceBetweenSymbol = true,
    ) {
        if (preg_match('/^[A-Z]{3}$/', $code) !== 1) {
            throw new InvalidCurrencyException("Currency code must be a 3-letter uppercase ISO 4217 code; got [{$code}].");
        }

        if ($minorUnit < 0 || $minorUnit > 8) {
            throw new InvalidCurrencyException("Currency minor unit must be between 0 and 8; got {$minorUnit}.");
        }
    }

    public static function of(self|string $currency): self
    {
        if ($currency instanceof self) {
            return $currency;
        }

        $code = strtoupper(trim($currency));

        if (isset(self::DEFINITIONS[$code])) {
            $def = self::DEFINITIONS[$code];

            return new self(
                code: $code,
                minorUnit: $def['minorUnit'],
                symbol: $def['symbol'],
                decimalSeparator: $def['decimalSeparator'],
                thousandsSeparator: $def['thousandsSeparator'],
                symbolPosition: $def['symbolPosition'],
                spaceBetweenSymbol: $def['spaceBetweenSymbol'],
            );
        }

        return new self(
            code: $code,
            minorUnit: 2,
            symbol: $code,
        );
    }

    public static function AOA(): self
    {
        return self::of('AOA');
    }

    public static function USD(): self
    {
        return self::of('USD');
    }

    public static function EUR(): self
    {
        return self::of('EUR');
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code && $this->minorUnit === $other->minorUnit;
    }

    public function withMinorUnit(int $minorUnit): self
    {
        return new self(
            code: $this->code,
            minorUnit: $minorUnit,
            symbol: $this->symbol,
            decimalSeparator: $this->decimalSeparator,
            thousandsSeparator: $this->thousandsSeparator,
            symbolPosition: $this->symbolPosition,
            spaceBetweenSymbol: $this->spaceBetweenSymbol,
        );
    }

    /**
     * @return array{code: string, minor_unit: int, symbol: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'code' => $this->code,
            'minor_unit' => $this->minorUnit,
            'symbol' => $this->symbol,
        ];
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
