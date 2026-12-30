<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Exceptions;

use DomainException;
use TinyBlocks\Currency\Currency;

/**
 * Raised when an operation receives money of another currency.
 */
final class CurrencyMismatch extends DomainException implements MoneyFailure
{
    /**
     * Creates a CurrencyMismatch from the two currencies.
     *
     * @param Currency $expected The currency that the operation accepts.
     * @param Currency $received The currency that it received.
     * @return CurrencyMismatch The created instance.
     */
    public static function between(Currency $expected, Currency $received): CurrencyMismatch
    {
        $template = 'Expected money in <%s>, but received <%s>.';

        return new CurrencyMismatch(message: sprintf($template, $expected->value, $received->value));
    }
}
