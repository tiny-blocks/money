<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Exceptions;

use DomainException;
use TinyBlocks\Money\Monetary;

/**
 * Raised when an amount that must be zero or more is negative.
 */
final class NegativeAmount extends DomainException implements MoneyFailure
{
    /**
     * Creates a NegativeAmount from the refused amount.
     *
     * @param Monetary $amount The refused amount.
     * @return NegativeAmount The created instance.
     */
    public static function from(Monetary $amount): NegativeAmount
    {
        $template = 'Amount <%s> must not be negative.';

        return new NegativeAmount(message: sprintf($template, $amount->toString()));
    }
}
