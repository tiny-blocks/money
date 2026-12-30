<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Math\RoundingMode;

use function abs;
use function intdiv;

final readonly class Quotient
{
    public static function rounded(RoundingMode $rounding, int $numerator, int $denominator): int
    {
        $quotient = intdiv($numerator, $denominator);
        $remainder = ($numerator % $denominator);
        $sign = ($remainder <=> 0);
        $isAwayFromZero = $rounding->roundsAwayFromZero(
            isEven: ($quotient % 2) === 0,
            comparison: (abs($remainder) <=> ($denominator - abs($remainder))),
            isNegative: $sign === -1
        );

        return $isAwayFromZero ? ($quotient + $sign) : $quotient;
    }
}
