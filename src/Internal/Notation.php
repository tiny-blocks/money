<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\Exceptions\IntegerOverflow;
use TinyBlocks\Math\Exceptions\MathFailure;
use TinyBlocks\Money\Exceptions\AmountOutOfRange;
use TinyBlocks\Money\Exceptions\InvalidAmount;

use function intval;
use function strcspn;
use function strlen;
use function strval;

final readonly class Notation
{
    private const string ZERO = '0';
    private const string PLAIN = '/^-?\d{1,14}(?:\.\d{0,%d})?$/D';
    private const string POINT = '.';

    private function __construct(private Currency $currency, private int $fractionDigits)
    {
    }

    public static function of(Currency $currency): Notation
    {
        return new Notation(currency: $currency, fractionDigits: $currency->fractionDigits());
    }

    public function read(string $amount): int
    {
        $digits = str_replace(self::POINT, '', $amount);
        $length = (strcspn($amount, self::POINT) + $this->fractionDigits);

        return preg_match(sprintf(self::PLAIN, $this->fractionDigits), $amount) === 1
            ? intval(str_pad($digits, $length, self::ZERO))
            : $this->readDecimal(amount: $amount);
    }

    public function write(int $minorUnits): string
    {
        $text = strval($minorUnits);

        if ($this->fractionDigits === 0) {
            return $text;
        }

        $template = $minorUnits < 0 ? '-%0*d' : '%0*d';
        $shortest = ($this->fractionDigits + 1);
        $digits = strlen($text) > $shortest ? $text : sprintf($template, $shortest, abs($minorUnits));

        return substr_replace($digits, self::POINT, -$this->fractionDigits, 0);
    }

    private function readDecimal(string $amount): int
    {
        try {
            $decimal = BigDecimal::fromString(value: $amount)->toScaleExact(scale: $this->fractionDigits);
        } catch (MathFailure $failure) {
            throw InvalidAmount::from(amount: $amount, currency: $this->currency, previous: $failure);
        }

        return $this->toMinorUnits(decimal: $decimal);
    }

    public function toMinorUnits(BigDecimal $decimal): int
    {
        try {
            return $decimal->unscaledValue()->toInteger();
        } catch (IntegerOverflow) {
            throw AmountOutOfRange::in(currency: $this->currency);
        }
    }
}
