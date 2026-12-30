<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Exceptions;

use RuntimeException;
use TinyBlocks\Currency\Currency;

/**
 * Raised when no rate leads from one currency to another.
 */
final class ExchangeRateNotFound extends RuntimeException implements MoneyFailure
{
    /**
     * Creates an ExchangeRateNotFound from the two currencies.
     *
     * @param Currency $source The currency of the amount.
     * @param Currency $target The currency asked for.
     * @return ExchangeRateNotFound The created instance.
     */
    public static function between(Currency $source, Currency $target): ExchangeRateNotFound
    {
        $template = 'No exchange rate leads from <%s> to <%s>.';

        return new ExchangeRateNotFound(message: sprintf($template, $source->value, $target->value));
    }
}
