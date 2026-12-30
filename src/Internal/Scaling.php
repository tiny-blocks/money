<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigInteger;
use TinyBlocks\Math\BigRational;
use TinyBlocks\Math\Number;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\ExchangeRate;
use TinyBlocks\Money\Monetary;
use TinyBlocks\Money\Money;

use function array_product;
use function is_int;
use function str_pad;
use function str_replace;
use function strcspn;
use function strlen;

final readonly class Scaling
{
    private const string ONE = '1';
    private const string ZERO = '0';
    private const string MINUS = '-';
    private const string POINT = '.';
    private const string PERCENT = '%';
    private const string MINUS_ONE = '-1';
    private const int PLACES_IN_A_HUNDRED = 2;

    /**
     * @param list<string> $numerators
     * @param list<string> $denominators
     */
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
            numerators: [Scaling::tenTo(exponent: $targetDigits)],
            denominators: [Scaling::tenTo(exponent: $sourceDigits)]
        ));
    }

    public static function by(Number $factor): Scaling
    {
        return $factor instanceof BigDecimal
            ? Scaling::byText(shift: 0, decimal: $factor->toString())
            : Scaling::byRational(factor: $factor->toBigRational());
    }

    public static function none(): Scaling
    {
        return new Scaling(numerators: [], denominators: []);
    }

    public static function part(Percentage $percentage): Scaling
    {
        $digits = rtrim($percentage->toString(), self::PERCENT);

        return Scaling::byText(shift: self::PLACES_IN_A_HUNDRED, decimal: $digits);
    }

    private static function tenTo(int $exponent): string
    {
        return str_pad(self::ONE, ($exponent + 1), self::ZERO);
    }

    private static function byText(int $shift, string $decimal): Scaling
    {
        $digits = str_replace(self::POINT, '', $decimal);
        $places = (strlen($digits) - strcspn($decimal, self::POINT));

        return new Scaling(numerators: [$digits], denominators: [Scaling::tenTo(exponent: ($places + $shift))]);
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

    private static function byRational(BigRational $factor): Scaling
    {
        return new Scaling(
            numerators: [$factor->numerator()->toString()],
            denominators: [$factor->denominator()->toString()]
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
                    decimal: $this->exactly(minorUnits: $minorUnits)->toDecimal(scale: 0, rounding: $rounding)
                ),
            currency: $target
        );
    }

    private function exactly(int $minorUnits): BigRational
    {
        return BigRational::ofFraction(
            numerator: $this->exactProduct(factors: [strval($minorUnits), ...$this->numerators]),
            denominator: $this->exactProduct(factors: $this->denominators)
        );
    }

    /**
     * @param list<string> $factors
     */
    private function exactProduct(array $factors): BigInteger
    {
        return array_reduce(
            $factors,
            static fn(BigInteger $product, string $factor): BigInteger => $product->multipliedBy(
                multiplier: BigInteger::of(value: $factor)
            ),
            BigInteger::one()
        );
    }
}
