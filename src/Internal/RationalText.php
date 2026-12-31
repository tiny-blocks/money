<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Math\BigRational;

final readonly class RationalText
{
    private function __construct(private BigRational $value)
    {
    }

    public static function from(BigRational $value): RationalText
    {
        return new RationalText(value: $value);
    }

    public function numerator(): string
    {
        return $this->value->numerator()->toString();
    }

    public function denominator(): string
    {
        return $this->value->denominator()->toString();
    }
}
