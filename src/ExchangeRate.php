<?php

declare(strict_types=1);

namespace TinyBlocks\Money;

use JsonSerializable;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\Exceptions\MathFailure;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Money\Exceptions\InvalidExchangeRate;
use TinyBlocks\Money\Internal\JsonBehavior;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * How much of the quote currency one unit of the base currency is worth.
 *
 * <p>The market writes it as a pair, base first. USD/BRL 5.40 means that one dollar is worth 5.40 reais.</p>
 */
#[Factory(method: 'of')]
final readonly class ExchangeRate implements ValueObject, JsonSerializable
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private function __construct(private Currency $base, private BigDecimal $rate, private Currency $quote)
    {
    }

    /**
     * Creates an ExchangeRate from the text of the rate.
     *
     * @param Currency $base The currency that is worth the rate.
     * @param string $rate The units of the quote currency for one unit of the base currency (e.g. '5.40').
     * @param Currency $quote The currency of the rate.
     * @return ExchangeRate The created instance.
     * @throws InvalidExchangeRate If the text is not a number above zero, or both currencies are the same.
     */
    public static function of(Currency $base, string $rate, Currency $quote): ExchangeRate
    {
        try {
            $decimal = BigDecimal::fromString(value: $rate);
        } catch (MathFailure $failure) {
            throw InvalidExchangeRate::becauseRateIsNotPositive(rate: $rate, previous: $failure);
        }

        if (!$decimal->isPositive()) {
            throw InvalidExchangeRate::becauseRateIsNotPositive(rate: $rate);
        }

        if ($base === $quote) {
            throw InvalidExchangeRate::becauseCurrenciesAreTheSame(currency: $base);
        }

        return new ExchangeRate(base: $base, rate: $decimal, quote: $quote);
    }

    /**
     * Returns the base currency.
     *
     * @return Currency The currency that is worth the rate.
     */
    public function base(): Currency
    {
        return $this->base;
    }

    /**
     * Returns the rate.
     *
     * @return BigDecimal The units of the quote currency for one unit of the base currency.
     */
    public function rate(): BigDecimal
    {
        return $this->rate;
    }

    /**
     * Returns the quote currency.
     *
     * @return Currency The currency of the rate.
     */
    public function quote(): Currency
    {
        return $this->quote;
    }

    /**
     * Returns the ExchangeRate as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The pair and the rate as text (e.g. '{"base":"USD","rate":"5.40","quote":"BRL"}').
     */
    public function toJson(): string
    {
        $template = '{"base":"%s","rate":"%s","quote":"%s"}';

        return sprintf($template, $this->base->value, $this->rate->toString(), $this->quote->value);
    }

    /**
     * Returns the ExchangeRate as text, for logs and messages.
     *
     * @return string The pair and the rate (e.g. 'USD/BRL 5.40').
     */
    public function toString(): string
    {
        $template = '%s/%s %s';

        return sprintf($template, $this->base->value, $this->quote->value, $this->rate->toString());
    }

    /**
     * Returns the other currency of the pair.
     *
     * @param Currency $currency One of the currencies of the pair.
     * @return Currency The other one.
     * @throws CurrencyMismatch If the currency is not in the pair.
     */
    public function oppositeOf(Currency $currency): Currency
    {
        return match ($currency) {
            $this->base  => $this->quote,
            $this->quote => $this->base,
            default      => throw CurrencyMismatch::between(expected: $this->base, received: $currency)
        };
    }
}
