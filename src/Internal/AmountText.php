<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\Exceptions\MathFailure;
use TinyBlocks\Money\Exceptions\InvalidAmount;

final readonly class AmountText
{
    private function __construct(private string $amount)
    {
    }

    public static function of(string $amount): AmountText
    {
        return new AmountText(amount: $amount);
    }

    public function toDecimal(Currency $currency): BigDecimal
    {
        try {
            return BigDecimal::fromString(value: $this->amount)->toScaleExact(scale: $currency->fractionDigits());
        } catch (MathFailure $failure) {
            throw InvalidAmount::from(amount: $this->amount, currency: $currency, previous: $failure);
        }
    }
}
