<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Math\BigInteger;

final readonly class Factors
{
    private function __construct(private array $values)
    {
    }

    public static function of(array $values): Factors
    {
        return new Factors(values: $values);
    }

    public function product(): BigInteger
    {
        return array_reduce(
            $this->values,
            static fn(BigInteger $product, string $factor): BigInteger => $product->multipliedBy(
                multiplier: BigInteger::of(value: $factor)
            ),
            BigInteger::one()
        );
    }
}
