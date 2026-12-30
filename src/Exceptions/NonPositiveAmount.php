<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Exceptions;

use DomainException;
use TinyBlocks\Money\Monetary;

/**
 * Raised when an amount that must be above zero is not.
 */
final class NonPositiveAmount extends DomainException implements MoneyFailure
{
    /**
     * Creates a NonPositiveAmount from the refused amount.
     *
     * @param Monetary $amount The refused amount.
     * @return NonPositiveAmount The created instance.
     */
    public static function from(Monetary $amount): NonPositiveAmount
    {
        $template = 'Amount <%s> must be greater than zero.';

        return new NonPositiveAmount(message: sprintf($template, $amount->toString()));
    }
}
