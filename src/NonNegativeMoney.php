<?php

declare(strict_types=1);

namespace TinyBlocks\Money;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Money\Exceptions\AmountOutOfRange;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Money\Exceptions\InvalidAmount;
use TinyBlocks\Money\Exceptions\NegativeAmount;
use TinyBlocks\Money\Internal\MonetaryBehavior;

/**
 * An amount of zero or more in a currency, such as a price that may be free.
 *
 * <p>A calculation that can change the sign belongs to {@see Money}. Reach it with
 * {@see NonNegativeMoney::toMoney()}, and bring the result back with {@see NonNegativeMoney::from()}.</p>
 */
#[Factory(method: 'of')]
final class NonNegativeMoney implements Monetary
{
    use MonetaryBehavior;

    private function __construct(Monetary $amount)
    {
        if ($amount->toMinorUnits() < 0) {
            throw NegativeAmount::from(amount: $amount);
        }

        $this->currency = $amount->currency();
        $this->minorUnits = $amount->toMinorUnits();
    }

    /**
     * Creates a NonNegativeMoney from the text of an amount.
     *
     * @param string $amount The amount in the unit of the currency (e.g. '19.90').
     * @param Currency $currency The currency of the amount.
     * @return NonNegativeMoney The created instance.
     * @throws InvalidAmount If the text is not a number, or has more fraction digits than the currency.
     * @throws NegativeAmount If the amount is negative.
     * @throws AmountOutOfRange If the amount leaves the range of a money.
     */
    public static function of(string $amount, Currency $currency): NonNegativeMoney
    {
        return new NonNegativeMoney(amount: Money::of(amount: $amount, currency: $currency));
    }

    /**
     * Creates a NonNegativeMoney from any amount, such as the result of a calculation.
     *
     * @param Monetary $amount The amount.
     * @return NonNegativeMoney The created instance.
     * @throws NegativeAmount If the amount is negative.
     */
    public static function from(Monetary $amount): NonNegativeMoney
    {
        return new NonNegativeMoney(amount: $amount);
    }

    /**
     * Creates a NonNegativeMoney from an integer in the smallest unit of the currency, such as cents.
     *
     * @param int $amount The amount in minor units (e.g. 1990 for 19.90 BRL).
     * @param Currency $currency The currency of the amount.
     * @return NonNegativeMoney The created instance.
     * @throws NegativeAmount If the amount is negative.
     */
    public static function fromMinorUnits(int $amount, Currency $currency): NonNegativeMoney
    {
        return new NonNegativeMoney(amount: Money::fromMinorUnits(amount: $amount, currency: $currency));
    }

    /**
     * Adds another amount of the same kind to this one, exactly.
     *
     * @param NonNegativeMoney $addend The amount to add.
     * @return NonNegativeMoney A new instance with the sum.
     * @throws AmountOutOfRange If the sum leaves the range of a money.
     * @throws CurrencyMismatch If the currencies differ.
     */
    public function plus(NonNegativeMoney $addend): NonNegativeMoney
    {
        return new NonNegativeMoney(amount: $this->toMoney()->plus(addend: $addend));
    }
}
