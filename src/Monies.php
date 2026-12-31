<?php

declare(strict_types=1);

namespace TinyBlocks\Money;

use TinyBlocks\Collection\Collection;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Money\Exceptions\AmountOutOfRange;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;

/**
 * Collection of Money, such as the parts of a split or the lines of an order.
 *
 * @extends Collection<Money>
 */
#[ElementType(type: Money::class)]
final class Monies extends Collection
{
    /**
     * Returns the sum of the monies, exactly.
     *
     * @param Currency $currency The currency of the total, which is the one of a total without monies.
     * @return Money The total, zero when there are no monies.
     * @throws AmountOutOfRange If the sum leaves the range of a money.
     * @throws CurrencyMismatch If a money has another currency.
     */
    public function total(Currency $currency): Money
    {
        return $this->reduce(
            accumulator: static fn(Money $total, Money $money): Money => $total->plus(addend: $money),
            initial: Money::zero(currency: $currency)
        );
    }
}
