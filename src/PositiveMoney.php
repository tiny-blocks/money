<?php

declare(strict_types=1);

namespace TinyBlocks\Money;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Money\Exceptions\AmountOutOfRange;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Money\Exceptions\InvalidAmount;
use TinyBlocks\Money\Exceptions\NonPositiveAmount;
use TinyBlocks\Money\Internal\MonetaryBehavior;

/**
 * An amount above zero in a currency, such as a charge or a payment.
 *
 * <p>A calculation that can change the sign belongs to {@see Money}. Reach it with {@see PositiveMoney::toMoney()}, and
 * bring the result back with {@see PositiveMoney::from()}.</p>
 */
#[Factory(method: 'of')]
final class PositiveMoney implements Monetary
{
    use MonetaryBehavior;

    private function __construct(Monetary $amount)
    {
        if ($amount->toMinorUnits() <= 0) {
            throw NonPositiveAmount::from(amount: $amount);
        }

        $this->currency = $amount->currency();
        $this->minorUnits = $amount->toMinorUnits();
    }

    /**
     * Creates a PositiveMoney from the text of an amount.
     *
     * @param string $amount The amount in the unit of the currency (e.g. '19.90').
     * @param Currency $currency The currency of the amount.
     * @return PositiveMoney The created instance.
     * @throws InvalidAmount If the text is not a number, or has more fraction digits than the currency.
     * @throws NonPositiveAmount If the amount is zero or negative.
     * @throws AmountOutOfRange If the amount leaves the range of a money.
     */
    public static function of(string $amount, Currency $currency): PositiveMoney
    {
        return new PositiveMoney(amount: Money::of(amount: $amount, currency: $currency));
    }

    /**
     * Creates a PositiveMoney from any amount, such as the result of a calculation.
     *
     * @param Monetary $amount The amount.
     * @return PositiveMoney The created instance.
     * @throws NonPositiveAmount If the amount is zero or negative.
     */
    public static function from(Monetary $amount): PositiveMoney
    {
        return new PositiveMoney(amount: $amount);
    }

    /**
     * Creates a PositiveMoney from an integer in the smallest unit of the currency, such as cents.
     *
     * @param int $amount The amount in minor units (e.g. 1990 for 19.90 BRL).
     * @param Currency $currency The currency of the amount.
     * @return PositiveMoney The created instance.
     * @throws NonPositiveAmount If the amount is zero or negative.
     */
    public static function fromMinorUnits(int $amount, Currency $currency): PositiveMoney
    {
        return new PositiveMoney(amount: Money::fromMinorUnits(amount: $amount, currency: $currency));
    }

    /**
     * Adds another amount of the same kind to this one, exactly.
     *
     * @param PositiveMoney $addend The amount to add.
     * @return PositiveMoney A new instance with the sum.
     * @throws AmountOutOfRange If the sum leaves the range of a money.
     * @throws CurrencyMismatch If the currencies differ.
     */
    public function plus(PositiveMoney $addend): PositiveMoney
    {
        return new PositiveMoney(amount: $this->toMoney()->plus(addend: $addend));
    }
}
