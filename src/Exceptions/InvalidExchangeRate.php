<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Exceptions;

use InvalidArgumentException;
use Throwable;
use TinyBlocks\Currency\Currency;

/**
 * Raised when an exchange rate is not a number above zero between two different currencies.
 */
final class InvalidExchangeRate extends InvalidArgumentException implements MoneyFailure
{
    /**
     * Creates the failure for a text that is not a number above zero.
     *
     * <p>The bytes that are not printable ASCII appear as escapes in the message.</p>
     *
     * @param string $rate The refused text.
     * @param Throwable|null $previous The reason of the refusal, or null when the text is a number.
     * @return InvalidExchangeRate The created failure.
     */
    public static function becauseRateIsNotPositive(string $rate, ?Throwable $previous = null): InvalidExchangeRate
    {
        $template = 'Exchange rate <%s> is not a number greater than zero.';

        return new InvalidExchangeRate(
            message: sprintf($template, addcslashes($rate, "\0..\37\177..\377")),
            previous: $previous
        );
    }

    /**
     * Creates the failure for a pair of one currency only.
     *
     * @param Currency $currency The currency on both sides.
     * @return InvalidExchangeRate The created failure.
     */
    public static function becauseCurrenciesAreTheSame(Currency $currency): InvalidExchangeRate
    {
        $template = 'An exchange rate needs two different currencies, got <%s> on both sides.';

        return new InvalidExchangeRate(message: sprintf($template, $currency->value));
    }
}
