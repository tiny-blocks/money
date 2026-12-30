<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Money\ExchangeRateProvider;

final readonly class ConversionPath
{
    public function __construct(private Currency $pivot, private ExchangeRateProvider $rates)
    {
    }

    public function direct(Currency $source, Currency $target): ?Scaling
    {
        if ($source === $target) {
            return Scaling::none();
        }

        $rate = ($this->rates->find(base: $source, quote: $target)
            ?? $this->rates->find(base: $target, quote: $source));

        return is_null($rate) ? null : Scaling::at(rate: $rate, source: $source);
    }

    public function throughPivot(Currency $source, Currency $target): ?Scaling
    {
        $toPivot = $this->direct(source: $source, target: $this->pivot);
        $fromPivot = $this->direct(source: $this->pivot, target: $target);

        return is_null($toPivot) || is_null($fromPivot) ? null : $toPivot->then(next: $fromPivot);
    }
}
