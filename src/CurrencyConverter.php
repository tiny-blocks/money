<?php

declare(strict_types=1);

namespace TinyBlocks\Money;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\Exceptions\AmountOutOfRange;
use TinyBlocks\Money\Exceptions\ExchangeRateNotFound;
use TinyBlocks\Money\Internal\ConversionPath;

/**
 * Converts money between currencies with the rates of an injected source.
 *
 * <p>It uses the rate of the pair in either direction, and otherwise goes through the pivot, the currency that the
 * source quotes the others against. The result is rounded once, at the end, whatever the path.</p>
 */
final readonly class CurrencyConverter
{
    /**
     * @param Currency $pivot The currency that the source quotes the others against (e.g. EUR for the European
     *                        Central Bank).
     * @param ExchangeRateProvider $rates The source of the rates.
     */
    public function __construct(private Currency $pivot, private ExchangeRateProvider $rates)
    {
    }

    /**
     * Converts an amount to a currency.
     *
     * @param Monetary $money The amount to convert.
     * @param Currency $target The currency of the result.
     * @param RoundingMode $rounding The policy applied to the discarded digits.
     * @return Money The converted money, which is the same amount when it already has the currency.
     * @throws ExchangeRateNotFound If the source has no rate that leads to the currency.
     * @throws AmountOutOfRange If the result leaves the range of a money.
     */
    public function convert(Monetary $money, Currency $target, RoundingMode $rounding): Money
    {
        $path = new ConversionPath(pivot: $this->pivot, rates: $this->rates);
        $source = $money->currency();
        $scaling = ($path->direct(source: $source, target: $target)
            ?? $path->throughPivot(source: $source, target: $target)
            ?? throw ExchangeRateNotFound::between(source: $source, target: $target));

        return $scaling->applyTo(money: $money, target: $target, rounding: $rounding);
    }
}
