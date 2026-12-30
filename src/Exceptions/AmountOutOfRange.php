<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Exceptions;

use OverflowException;
use TinyBlocks\Currency\Currency;

/**
 * Raised when an amount does not fit an integer of 64 bits in the smallest unit of its currency.
 */
final class AmountOutOfRange extends OverflowException implements MoneyFailure
{
    /**
     * Creates an AmountOutOfRange for a currency.
     *
     * @param Currency $currency The currency of the amount.
     * @return AmountOutOfRange The created instance.
     */
    public static function in(Currency $currency): AmountOutOfRange
    {
        $template = 'The amount in <%s> does not fit an integer of 64 bits in minor units.';

        return new AmountOutOfRange(message: sprintf($template, $currency->value));
    }
}
