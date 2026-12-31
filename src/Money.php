<?php

declare(strict_types=1);

namespace TinyBlocks\Money;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigDecimals;
use TinyBlocks\Math\Exceptions\DivisionByZero;
use TinyBlocks\Math\Exceptions\NegativeWeight;
use TinyBlocks\Math\Exceptions\PartsOutOfRange;
use TinyBlocks\Math\Number;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\Exceptions\AmountOutOfRange;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Money\Exceptions\InvalidAmount;
use TinyBlocks\Money\Internal\MinorUnits;
use TinyBlocks\Money\Internal\MonetaryBehavior;
use TinyBlocks\Money\Internal\Notation;
use TinyBlocks\Money\Internal\Scaling;

/**
 * An amount in a currency, of any sign, with exactly the fraction digits that ISO 4217 defines for it.
 *
 * <p>Addition, subtraction, and comparison are exact and accept only the same currency. Rounding happens only where
 * the caller names a {@see RoundingMode}.</p>
 *
 * <p>The amount is an integer of 64 bits in the smallest unit of the currency, so in a currency with cents it goes up
 * to 92 quadrillion. A calculation that leaves this range is refused, never truncated.</p>
 */
#[Factory(method: 'of')]
final class Money implements Monetary
{
    use MonetaryBehavior;

    private function __construct(Currency $currency, int|float $minorUnits)
    {
        $this->currency = $currency;
        $this->minorUnits = is_int($minorUnits) ? $minorUnits : throw AmountOutOfRange::in(currency: $currency);
    }

    /**
     * Creates Money from the text of an amount.
     *
     * <p>Missing fraction digits are filled with zeros, and an excess of digits is refused, never rounded.</p>
     *
     * @param string $amount The amount in the unit of the currency (e.g. '19.90').
     * @param Currency $currency The currency of the amount.
     * @return Money The created instance.
     * @throws InvalidAmount If the text is not a number, or has more fraction digits than the currency.
     * @throws AmountOutOfRange If the amount leaves the range of a money.
     */
    public static function of(string $amount, Currency $currency): Money
    {
        return new Money(currency: $currency, minorUnits: Notation::of(currency: $currency)->read(amount: $amount));
    }

    /**
     * Creates a Money of zero.
     *
     * @param Currency $currency The currency of the amount.
     * @return Money The created instance.
     */
    public static function zero(Currency $currency): Money
    {
        return new Money(currency: $currency, minorUnits: 0);
    }

    /**
     * Creates Money from a decimal, rounded to the fraction digits of the currency.
     *
     * @param BigDecimal $amount The amount in the unit of the currency.
     * @param Currency $currency The currency of the amount.
     * @param RoundingMode $rounding The policy applied to the discarded digits.
     * @return Money The created instance.
     * @throws AmountOutOfRange If the amount leaves the range of a money.
     */
    public static function fromDecimal(BigDecimal $amount, Currency $currency, RoundingMode $rounding): Money
    {
        $decimal = $amount->toScale(scale: $currency->fractionDigits(), rounding: $rounding);

        return new Money(
            currency: $currency,
            minorUnits: Notation::of(currency: $currency)->toMinorUnits(decimal: $decimal)
        );
    }

    /**
     * Creates Money from an integer in the smallest unit of the currency, such as cents.
     *
     * @param int $amount The amount in minor units (e.g. 1990 for 19.90 BRL).
     * @param Currency $currency The currency of the amount.
     * @return Money The created instance.
     */
    public static function fromMinorUnits(int $amount, Currency $currency): Money
    {
        return new Money(currency: $currency, minorUnits: $amount);
    }

    /**
     * Adds another amount to this one, exactly.
     *
     * @param Monetary $addend The amount to add.
     * @return Money A new instance with the sum.
     * @throws AmountOutOfRange If the sum leaves the range of a money.
     * @throws CurrencyMismatch If the currencies differ.
     */
    public function plus(Monetary $addend): Money
    {
        return new Money(
            currency: $this->currency,
            minorUnits: ($this->minorUnits + MinorUnits::in(currency: $this->currency)->of(money: $addend))
        );
    }

    /**
     * Subtracts another amount from this one, exactly.
     *
     * @param Monetary $subtrahend The amount to subtract.
     * @return Money A new instance with the difference, which may be negative.
     * @throws AmountOutOfRange If the difference leaves the range of a money.
     * @throws CurrencyMismatch If the currencies differ.
     */
    public function minus(Monetary $subtrahend): Money
    {
        return new Money(
            currency: $this->currency,
            minorUnits: ($this->minorUnits - MinorUnits::in(currency: $this->currency)->of(money: $subtrahend))
        );
    }

    /**
     * Splits this money into equal parts that sum back to it exactly.
     *
     * <p>The parts differ by one minor unit at most, and the larger ones come first.</p>
     *
     * @param int $parts The number of parts, at least one.
     * @return Monies The parts.
     * @throws PartsOutOfRange If the number of parts is less than one.
     */
    public function split(int $parts): Monies
    {
        if ($parts < 1) {
            throw PartsOutOfRange::becausePartsAreBelowOne(parts: $parts);
        }

        $share = intdiv($this->minorUnits, $parts);
        $leftover = ($this->minorUnits % $parts);
        $larger = new Money(currency: $this->currency, minorUnits: ($share + ($leftover <=> 0)));
        $smaller = new Money(currency: $this->currency, minorUnits: $share);

        return Monies::createFrom(elements: array_pad(array_pad([], abs($leftover), $larger), $parts, $smaller));
    }

    /**
     * Multiplies this money by a quantity, exactly.
     *
     * @param int $quantity The quantity.
     * @return Money A new instance with the product.
     * @throws AmountOutOfRange If the product leaves the range of a money.
     */
    public function times(int $quantity): Money
    {
        return new Money(currency: $this->currency, minorUnits: ($this->minorUnits * $quantity));
    }

    /**
     * Returns this money with the opposite sign.
     *
     * @return Money A new instance with the sign flipped.
     * @throws AmountOutOfRange If the amount is the lowest one, which has no opposite.
     */
    public function negated(): Money
    {
        return new Money(currency: $this->currency, minorUnits: -$this->minorUnits);
    }

    /**
     * Returns the part of this money that a percentage represents.
     *
     * @param RoundingMode $rounding The policy applied to the discarded digits.
     * @param Percentage $percentage The percentage to take.
     * @return Money A new instance with the part.
     * @throws AmountOutOfRange If the part leaves the range of a money.
     */
    public function portion(RoundingMode $rounding, Percentage $percentage): Money
    {
        return Scaling::part(percentage: $percentage)->applyTo(
            money: $this,
            target: $this->currency,
            rounding: $rounding
        );
    }

    public function toMoney(): Money
    {
        return $this;
    }

    /**
     * Returns the magnitude of this money.
     *
     * @return Money A new instance without the sign.
     * @throws AmountOutOfRange If the amount is the lowest one, which has no opposite.
     */
    public function absolute(): Money
    {
        return new Money(currency: $this->currency, minorUnits: abs($this->minorUnits));
    }

    /**
     * Splits this money among weights so that the parts sum back to it exactly.
     *
     * <p>The minor units left over go to the parts that lost the largest fraction, ties broken by position.</p>
     *
     * @param BigDecimals $weights The weights, in order, each of them non-negative.
     * @return Monies The parts, in the order of the weights.
     * @throws NegativeWeight If any weight is negative.
     * @throws DivisionByZero If the weights sum to zero.
     */
    public function allocate(BigDecimals $weights): Monies
    {
        $shares = BigDecimal::of(value: $this->minorUnits)->allocate(scale: 0, weights: $weights);

        return Monies::createFrom(elements: array_map(
            fn(BigDecimal $share): Money => new Money(
                currency: $this->currency,
                minorUnits: $share->unscaledValue()->toInteger()
            ),
            $shares->all()
        ));
    }

    /**
     * Divides this money by a number and rounds the quotient once.
     *
     * <p>The rounded parts may not sum back to this money. To divide it among people or installments, use
     * {@see Money::split()} or {@see Money::allocate()}.</p>
     *
     * @param Number $divisor The decimal, integer, or fraction to divide by.
     * @param RoundingMode $rounding The policy applied to the discarded digits.
     * @return Money A new instance with the rounded quotient.
     * @throws DivisionByZero If the divisor is zero.
     * @throws AmountOutOfRange If the quotient leaves the range of a money.
     */
    public function dividedBy(Number $divisor, RoundingMode $rounding): Money
    {
        if ($divisor->isZero()) {
            throw DivisionByZero::becauseDivisorIsZero(dividend: $this->amount);
        }

        return Scaling::inverseOf(divisor: $divisor)->applyTo(
            money: $this,
            target: $this->currency,
            rounding: $rounding
        );
    }

    /**
     * Tells whether the amount is less than zero.
     *
     * @return bool True when the amount is negative.
     */
    public function isNegative(): bool
    {
        return $this->minorUnits < 0;
    }

    /**
     * Tells whether the amount is greater than zero.
     *
     * @return bool True when the amount is positive.
     */
    public function isPositive(): bool
    {
        return $this->minorUnits > 0;
    }

    /**
     * Converts this money at a rate and rounds the result once.
     *
     * <p>The rate converts in both directions. At 5.40 BRL for each USD, dollars are multiplied and reais are divided
     * by it.</p>
     *
     * @param ExchangeRate $rate The rate, which has the currency of this money on one of its sides.
     * @param RoundingMode $rounding The policy applied to the discarded digits.
     * @return Money A new instance in the other currency of the rate.
     * @throws CurrencyMismatch If the rate does not have the currency of this money.
     * @throws AmountOutOfRange If the result leaves the range of a money.
     */
    public function convertedAt(ExchangeRate $rate, RoundingMode $rounding): Money
    {
        return Scaling::at(rate: $rate, source: $this->currency)->applyTo(
            money: $this,
            target: $rate->oppositeOf(currency: $this->currency),
            rounding: $rounding
        );
    }

    /**
     * Multiplies this money by a number and rounds the product once.
     *
     * @param RoundingMode $rounding The policy applied to the discarded digits.
     * @param Number $multiplier The decimal, integer, or fraction to multiply by.
     * @return Money A new instance with the rounded product.
     * @throws AmountOutOfRange If the product leaves the range of a money.
     */
    public function multipliedBy(RoundingMode $rounding, Number $multiplier): Money
    {
        return Scaling::by(factor: $multiplier)->applyTo(
            money: $this,
            target: $this->currency,
            rounding: $rounding
        );
    }
}
