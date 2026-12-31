<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use function str_replace;
use function strcspn;
use function strlen;

final readonly class DecimalText
{
    private const string POINT = '.';

    private function __construct(private string $digits, private int $places)
    {
    }

    public static function from(string $value): DecimalText
    {
        $digits = str_replace(self::POINT, '', $value);

        return new DecimalText(digits: $digits, places: (strlen($digits) - strcspn($value, self::POINT)));
    }

    public function numerator(): string
    {
        return $this->digits;
    }

    public function denominator(): string
    {
        return PowerOfTen::of(exponent: $this->places)->toString();
    }
}
