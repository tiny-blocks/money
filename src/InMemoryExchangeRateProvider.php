<?php

declare(strict_types=1);

namespace TinyBlocks\Money;

use TinyBlocks\Currency\Currency;

/**
 * Exchange rates already loaded, such as the daily table of a central bank, or fixed ones for a test.
 */
final readonly class InMemoryExchangeRateProvider implements ExchangeRateProvider
{
    /**
     * @param array<string, array<string, ExchangeRate>> $rates
     */
    private function __construct(private array $rates)
    {
    }

    /**
     * Creates an InMemoryExchangeRateProvider from the rates.
     *
     * @param ExchangeRate ...$rates The rates. When a pair repeats, the last one counts.
     * @return InMemoryExchangeRateProvider The created instance.
     */
    public static function from(ExchangeRate ...$rates): InMemoryExchangeRateProvider
    {
        $pairs = [];

        foreach ($rates as $rate) {
            $pairs[$rate->base()->value][$rate->quote()->value] = $rate;
        }

        return new InMemoryExchangeRateProvider(rates: $pairs);
    }

    public function find(Currency $base, Currency $quote): ?ExchangeRate
    {
        return ($this->rates[$base->value][$quote->value] ?? null);
    }
}
