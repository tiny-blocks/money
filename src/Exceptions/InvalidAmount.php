<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Exceptions;

use InvalidArgumentException;
use Throwable;
use TinyBlocks\Currency\Currency;

/**
 * Raised when a text is not an amount of the currency.
 */
final class InvalidAmount extends InvalidArgumentException implements MoneyFailure
{
    /**
     * Creates an InvalidAmount from the refused text.
     *
     * <p>The bytes that are not printable ASCII appear as escapes in the message.</p>
     *
     * @param string $amount The refused text.
     * @param Currency $currency The currency of the amount.
     * @param Throwable $previous The reason of the refusal.
     * @return InvalidAmount The created instance.
     */
    public static function from(string $amount, Currency $currency, Throwable $previous): InvalidAmount
    {
        $template = 'Amount <%s> is not a number with up to %d fraction digits, as <%s> requires.';

        return new InvalidAmount(
            message: sprintf(
                $template,
                addcslashes($amount, "\0..\37\177..\377"),
                $currency->fractionDigits(),
                $currency->value
            ),
            previous: $previous
        );
    }
}
