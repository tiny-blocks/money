<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Money\Monetary;

final readonly class MinorUnits
{
    private function __construct(private Currency $currency)
    {
    }

    public static function in(Currency $currency): MinorUnits
    {
        return new MinorUnits(currency: $currency);
    }

    public function of(Monetary $money): int
    {
        return $money->currency() === $this->currency
            ? $money->toMinorUnits()
            : throw CurrencyMismatch::between(expected: $this->currency, received: $money->currency());
    }
}
