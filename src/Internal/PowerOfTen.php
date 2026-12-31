<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use function str_pad;

final readonly class PowerOfTen
{
    private const string ONE = '1';
    private const string ZERO = '0';

    private function __construct(private int $exponent)
    {
    }

    public static function of(int $exponent): PowerOfTen
    {
        return new PowerOfTen(exponent: $exponent);
    }

    public function toString(): string
    {
        return str_pad(self::ONE, ($this->exponent + 1), self::ZERO);
    }
}
