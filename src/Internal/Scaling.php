<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigRational;
use TinyBlocks\Math\Number;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\ExchangeRate;
use TinyBlocks\Money\Monetary;
use TinyBlocks\Money\Money;

use function array_product;
use function is_int;
use function str_replace;
use function strval;

final readonly class Scaling
{
    private const string ONE = '1';
    private const string MINUS = '-';
    private const string HUNDRED = '100';
    private const string PERCENT = '%';
    private const string MINUS_ONE = '-1';

    private function __construct(private array $numerators, private array $denominators)
    {
    }

    public static function at(ExchangeRate $rate, Currency $source): Scaling
    {
        $directed = $source === $rate->base()
            ? Scaling::by(factor: $rate->rate())
            : Scaling::inverseOf(divisor: $rate->rate());
        $sourceDigits = $source->fractionDigits();
        $targetDigits = $rate->oppositeOf(currency: $source)->fractionDigits();

        return $directed->then(next: new Scaling(
            numerators: [PowerOfTen::of(exponent: $targetDigits)->toString()],
            denominators: [PowerOfTen::of(exponent: $sourceDigits)->toString()]
        ));
    }

    public static function by(Number $factor): Scaling
    {
        $exact = $factor instanceof BigDecimal
            ? DecimalText::from(value: $factor->toString())
            : RationalText::from(value: $factor->toBigRational());

        return new Scaling(numerators: [$exact->numerator()], denominators: [$exact->denominator()]);
    }

    public static function none(): Scaling
    {
        return new Scaling(numerators: [], denominators: []);
    }

    public static function part(Percentage $percentage): Scaling
    {
        $decimal = DecimalText::from(value: rtrim($percentage->toString(), self::PERCENT));

        return new Scaling(
            numerators: [$decimal->numerator()],
            denominators: [$decimal->denominator(), self::HUNDRED]
        );
    }

    public static function inverseOf(Number $divisor): Scaling
    {
        $scaling = Scaling::by(factor: $divisor);
        $numerators = $scaling->denominators;
        $numerators[] = $divisor->isNegative() ? self::MINUS_ONE : self::ONE;

        return new Scaling(
            numerators: $numerators,
            denominators: str_replace(self::MINUS, '', $scaling->numerators)
        );
    }

    public function then(Scaling $next): Scaling
    {
        return new Scaling(
            numerators: [...$this->numerators, ...$next->numerators],
            denominators: [...$this->denominators, ...$next->denominators]
        );
    }

    public function applyTo(Monetary $money, Currency $target, RoundingMode $rounding): Money
    {
        $minorUnits = $money->toMinorUnits();
        $numerator = array_product([$minorUnits, ...$this->numerators]);
        $denominator = array_product($this->denominators);

        return Money::fromMinorUnits(
            amount: is_int($numerator) && is_int($denominator)
                ? Quotient::rounded(rounding: $rounding, numerator: $numerator, denominator: $denominator)
                : Notation::of(currency: $target)->toMinorUnits(
                    decimal: BigRational::ofFraction(
                        numerator: Factors::of(values: [strval($minorUnits), ...$this->numerators])->product(),
                        denominator: Factors::of(values: $this->denominators)->product()
                    )->toDecimal(scale: 0, rounding: $rounding)
                ),
            currency: $target
        );
    }
}
