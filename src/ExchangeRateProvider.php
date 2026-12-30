<?php

declare(strict_types=1);

namespace TinyBlocks\Money;

use TinyBlocks\Currency\Currency;

/**
 * Source of exchange rates, such as the API of a central bank or a table of the application.
 *
 * <p>Return only the rates that the source has. {@see CurrencyConverter} derives the opposite direction and the pairs
 * that go through its pivot.</p>
 */
interface ExchangeRateProvider
{
    /**
     * Finds the rate of a pair.
     *
     * @param Currency $base The currency that is worth the rate.
     * @param Currency $quote The currency of the rate.
     * @return ExchangeRate|null The rate, or null when the source does not have the pair in this direction.
     */
    public function find(Currency $base, Currency $quote): ?ExchangeRate;
}
