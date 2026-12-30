<?php

declare(strict_types=1);

namespace TinyBlocks\Money;

use JsonSerializable;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Vo\ValueObject;

/**
 * An amount in a currency, whatever signs it accepts.
 *
 * <p>{@see Money} accepts every sign, {@see NonNegativeMoney} refuses a negative amount, and {@see PositiveMoney}
 * refuses zero too. All of them compare with each other, and calculations take any of them.</p>
 */
interface Monetary extends ValueObject, JsonSerializable
{
    /**
     * Returns the amount.
     *
     * @return BigDecimal The amount in the unit of the currency, at its fraction digits.
     */
    public function amount(): BigDecimal;

    /**
     * Tells whether the amount is zero.
     *
     * @return bool True when the amount is zero.
     */
    public function isZero(): bool;

    /**
     * Returns the amount as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The amount as text and the currency code (e.g. '{"amount":"19.90","currency":"BRL"}').
     */
    public function toJson(): string;

    /**
     * Returns the same amount as a Money, which has the calculations.
     *
     * @return Money The same amount in the same currency.
     */
    public function toMoney(): Money;

    /**
     * Returns the currency.
     *
     * @return Currency The currency of the amount.
     */
    public function currency(): Currency;

    /**
     * Returns the amount as text, for logs and messages.
     *
     * @return string The currency code and the amount (e.g. 'BRL 19.90').
     */
    public function toString(): string;

    /**
     * Compares this amount with another one.
     *
     * @param Monetary $other The amount to compare against.
     * @return int A negative number, zero, or a positive number.
     * @throws CurrencyMismatch If the currencies differ.
     */
    public function compareTo(Monetary $other): int;

    /**
     * Tells whether this amount is less than another one.
     *
     * @param Monetary $other The amount to compare against.
     * @return bool True when this amount is below the other one.
     * @throws CurrencyMismatch If the currencies differ.
     */
    public function isLessThan(Monetary $other): bool;

    /**
     * Returns the amount as an integer in the smallest unit of the currency, such as cents.
     *
     * @return int The amount in minor units (e.g. 1990 for 19.90 BRL).
     */
    public function toMinorUnits(): int;

    /**
     * Tells whether this amount is greater than another one.
     *
     * @param Monetary $other The amount to compare against.
     * @return bool True when this amount is above the other one.
     * @throws CurrencyMismatch If the currencies differ.
     */
    public function isGreaterThan(Monetary $other): bool;

    /**
     * Tells whether another amount has the same currency.
     *
     * @param Monetary $other The amount to compare against.
     * @return bool True when the currencies are the same.
     */
    public function hasSameCurrencyAs(Monetary $other): bool;

    /**
     * Tells whether this amount is less than or equal to another one.
     *
     * @param Monetary $other The amount to compare against.
     * @return bool True when this amount is not above the other one.
     * @throws CurrencyMismatch If the currencies differ.
     */
    public function isLessThanOrEqualTo(Monetary $other): bool;

    /**
     * Tells whether this amount is greater than or equal to another one.
     *
     * @param Monetary $other The amount to compare against.
     * @return bool True when this amount is not below the other one.
     * @throws CurrencyMismatch If the currencies differ.
     */
    public function isGreaterThanOrEqualTo(Monetary $other): bool;
}
