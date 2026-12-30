<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Mapper\Transient;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigInteger;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Money\Monetary;
use TinyBlocks\Money\Money;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

trait MonetaryBehavior
{
    use ValueObjectBehavior;

    private string $amount {
        get => Notation::of(currency: $this->currency)->write(minorUnits: $this->minorUnits);
    }

    private readonly Currency $currency;

    #[Transient]
    private readonly int $minorUnits;

    public function amount(): BigDecimal
    {
        return BigDecimal::ofUnscaledValue(
            scale: $this->currency->fractionDigits(),
            unscaled: BigInteger::of(value: $this->minorUnits)
        );
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof static
            && $this->currency === $other->currency
            && $this->minorUnits === $other->minorUnits;
    }

    public function isZero(): bool
    {
        return $this->minorUnits === 0;
    }

    public function toJson(): string
    {
        $template = '{"amount":"%s","currency":"%s"}';

        return sprintf($template, $this->amount, $this->currency->value);
    }

    public function toMoney(): Money
    {
        return Money::fromMinorUnits(amount: $this->minorUnits, currency: $this->currency);
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    public function toString(): string
    {
        $template = '%s %s';

        return sprintf($template, $this->currency->value, $this->amount);
    }

    public function compareTo(Monetary $other): int
    {
        return ($this->minorUnits <=> $this->comparableUnits(other: $other));
    }

    public function isLessThan(Monetary $other): bool
    {
        return $this->compareTo(other: $other) < 0;
    }

    public function toMinorUnits(): int
    {
        return $this->minorUnits;
    }

    public function isGreaterThan(Monetary $other): bool
    {
        return $this->compareTo(other: $other) > 0;
    }

    public function jsonSerialize(): mixed
    {
        return ['amount' => $this->amount, 'currency' => $this->currency->value];
    }

    private function comparableUnits(Monetary $other): int
    {
        return $other->currency() === $this->currency
            ? $other->toMinorUnits()
            : throw CurrencyMismatch::between(expected: $this->currency, received: $other->currency());
    }

    public function hasSameCurrencyAs(Monetary $other): bool
    {
        return $this->currency === $other->currency();
    }

    public function isLessThanOrEqualTo(Monetary $other): bool
    {
        return $this->compareTo(other: $other) <= 0;
    }

    public function isGreaterThanOrEqualTo(Monetary $other): bool
    {
        return $this->compareTo(other: $other) >= 0;
    }
}
