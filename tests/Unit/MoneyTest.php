<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Money\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigDecimals;
use TinyBlocks\Math\BigRational;
use TinyBlocks\Math\Exceptions\DivisionByZero;
use TinyBlocks\Math\Exceptions\InexactConversion;
use TinyBlocks\Math\Exceptions\PartsOutOfRange;
use TinyBlocks\Math\Number;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\Exceptions\AmountOutOfRange;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Money\Exceptions\InvalidAmount;
use TinyBlocks\Money\Money;

final class MoneyTest extends TestCase
{
    public function testPlusThenTheSumIsExact(): void
    {
        /** @Given a money */
        $price = Money::of(amount: '0.10', currency: Currency::BRL);

        /** @When adding another one */
        $total = $price->plus(addend: Money::of(amount: '0.20', currency: Currency::BRL));

        /** @Then the sum is exact */
        self::assertSame('BRL 0.30', $total->toString());
    }

    public function testTimesThenTheProductIsExact(): void
    {
        /** @Given a price */
        $price = Money::of(amount: '19.90', currency: Currency::BRL);

        /** @When multiplying it by a quantity */
        $total = $price->times(quantity: 3);

        /** @Then the product keeps the fraction digits */
        self::assertSame('BRL 59.70', $total->toString());
    }

    public function testFromDecimalThenItIsRoundedAsAsked(): void
    {
        /** @Given a decimal with more digits than the currency */
        $amount = BigDecimal::of(value: '10.125');

        /** @When creating the money */
        $money = Money::fromDecimal(amount: $amount, currency: Currency::BRL, rounding: RoundingMode::HalfUp);

        /** @Then it is rounded */
        self::assertSame('10.13', $money->amount()->toString());
    }

    public function testSplitThenThePartsSumBackToTheTotal(): void
    {
        /** @Given a price that does not divide evenly */
        $price = Money::of(amount: '100.00', currency: Currency::BRL);

        /** @When splitting it in three */
        $installments = $price->split(parts: 3);

        /** @Then the larger parts come first */
        self::assertSame(
            '[{"amount":"33.34","currency":"BRL"},{"amount":"33.33","currency":"BRL"},'
                . '{"amount":"33.33","currency":"BRL"}]',
            $installments->toJson()
        );

        /** @And they sum back to the price */
        self::assertTrue($price->equals(other: $installments->total(currency: Currency::BRL)));
    }

    #[DataProvider('comparisonsDataProvider')]
    public function testComparisonsThenTheyFollowTheAmounts(string $first, string $second, array $expected): void
    {
        /** @Given two amounts in the same currency */

        /** @When comparing the first with the second */
        $money = Money::of(amount: $first, currency: Currency::BRL);

        /** @Then each comparison follows the order */
        $other = Money::of(amount: $second, currency: Currency::BRL);
        self::assertSame($expected, [
            $money->compareTo(other: $other),
            $money->isLessThan(other: $other),
            $money->isLessThanOrEqualTo(other: $other),
            $money->isGreaterThan(other: $other),
            $money->isGreaterThanOrEqualTo(other: $other)
        ]);
    }

    public function testMinusThenTheDifferenceMayBeNegative(): void
    {
        /** @Given a money */
        $balance = Money::of(amount: '10.00', currency: Currency::BRL);

        /** @When subtracting a larger one */
        $remaining = $balance->minus(subtrahend: Money::of(amount: '12.50', currency: Currency::BRL));

        /** @Then the difference is negative */
        self::assertSame('BRL -2.50', $remaining->toString());
    }

    public function testPortionThenItIsThePercentageRounded(): void
    {
        /** @Given a price */
        $price = Money::of(amount: '19.90', currency: Currency::BRL);

        /** @When taking a percentage of it */
        $discount = $price->portion(rounding: RoundingMode::HalfEven, percentage: Percentage::of(value: '12.5%'));

        /** @Then the part is rounded as asked */
        self::assertSame('BRL 2.49', $discount->toString());
    }

    public function testAllocateThenThePartsFollowTheWeights(): void
    {
        /** @Given a payment */
        $payment = Money::of(amount: '0.05', currency: Currency::BRL);

        /** @When allocating it */
        $shares = $payment->allocate(weights: BigDecimals::of(3, 7));

        /** @Then each part follows its weight, and no cent is lost */
        self::assertSame(
            '[{"amount":"0.02","currency":"BRL"},{"amount":"0.03","currency":"BRL"}]',
            $shares->toJson()
        );
    }

    public function testZeroThenTheAmountIsZeroInTheCurrency(): void
    {
        /** @Given a currency without fraction digits */
        $currency = Currency::JPY;

        /** @When creating a money of zero */
        $money = Money::zero(currency: $currency);

        /** @Then its text has no fraction digits */
        self::assertSame('JPY 0', $money->toString());

        /** @And its currency is the given one */
        self::assertSame($currency, $money->currency());
    }

    public function testDividedByThenTheQuotientIsRoundedOnce(): void
    {
        /** @Given a refund */
        $refund = Money::of(amount: '-10.00', currency: Currency::BRL);

        /** @When dividing it by a number */
        $quotient = $refund->dividedBy(divisor: BigDecimal::of(value: '-3'), rounding: RoundingMode::HalfUp);

        /** @Then the quotient is rounded as asked */
        self::assertSame('BRL 3.33', $quotient->toString());
    }

    #[DataProvider('signsDataProvider')]
    public function testSignPredicatesThenTheyFollowTheAmount(string $amount, array $expected): void
    {
        /** @Given an amount */

        /** @When creating the money */
        $money = Money::of(amount: $amount, currency: Currency::BRL);

        /** @Then each predicate follows the sign */
        self::assertSame($expected, [$money->isNegative(), $money->isZero(), $money->isPositive()]);
    }

    public function testToJsonThenItIsTheTextJsonEncodeWrites(): void
    {
        /** @Given a money */
        $money = Money::of(amount: '19.90', currency: Currency::BRL);

        /** @When converting it to JSON */
        $json = $money->toJson();

        /** @Then the amount is text */
        self::assertSame('{"amount":"19.90","currency":"BRL"}', $json);

        /** @And json_encode writes the same */
        self::assertSame($json, json_encode($money));
    }

    public function testEqualsThenTheAmountAndTheCurrencyCount(): void
    {
        /** @Given a money */
        $money = Money::of(amount: '10.00', currency: Currency::BRL);

        /** @When creating it again from its minor units */
        $same = Money::fromMinorUnits(amount: 1000, currency: Currency::BRL);

        /** @Then both are equal */
        self::assertTrue($money->equals(other: $same));

        /** @And they have the same hash */
        self::assertSame($money->hashCode(), $same->hashCode());

        /** @And the same amount in another currency is different */
        self::assertFalse(
            $money->equals(other: Money::of(amount: '10.00', currency: Currency::USD))
        );
    }

    public function testOfWhenTextIsRefusedThenTheReasonIsKept(): void
    {
        /** @Given an amount with more fraction digits than the currency */
        $amount = '19.901';

        try {
            /** @When creating the money */
            Money::of(amount: $amount, currency: Currency::BRL);
            self::fail('InvalidAmount was expected.');
        } catch (InvalidAmount $exception) {
            /** @Then the previous exception has the reason */
            self::assertInstanceOf(InexactConversion::class, $exception->getPrevious());
        }
    }

    public function testMultipliedByThenTheProductIsRoundedOnce(): void
    {
        /** @Given a price */
        $price = Money::of(amount: '10.00', currency: Currency::BRL);

        /** @And a fraction without an exact decimal */
        $third = BigRational::of(value: '2/3');

        /** @When multiplying it by the fraction */
        $share = $price->multipliedBy(rounding: RoundingMode::HalfUp, multiplier: $third);

        /** @Then the product is rounded as asked */
        self::assertSame('BRL 6.67', $share->toString());
    }

    public function testSplitWhenThereIsOnePartThenItIsTheMoney(): void
    {
        /** @Given a money */
        $price = Money::of(amount: '1.00', currency: Currency::BRL);

        /** @When splitting it in one part */
        $parts = $price->split(parts: 1);

        /** @Then the part is the whole amount */
        self::assertSame('[{"amount":"1.00","currency":"BRL"}]', $parts->toJson());
    }

    public function testNegatedAndAbsoluteThenOnlyTheSignChanges(): void
    {
        /** @Given a money */
        $money = Money::of(amount: '5.00', currency: Currency::BRL);

        /** @When flipping its sign */
        $negated = $money->negated();

        /** @Then it is negative */
        self::assertSame('BRL -5.00', $negated->toString());

        /** @And its magnitude is the first money */
        self::assertSame('BRL 5.00', $negated->absolute()->toString());
    }

    #[DataProvider('writtenAmountsDataProvider')]
    public function testOfWhenTheTextVariesThenTheAmountIsTheSame(
        int $expected,
        string $amount,
        Currency $currency
    ): void {
        /** @Given a text that the currency accepts */

        /** @When creating the money */
        $money = Money::of(amount: $amount, currency: $currency);

        /** @Then it has the expected minor units */
        self::assertSame($expected, $money->toMinorUnits());
    }

    public function testSplitWhenThereIsNoPartThenPartsOutOfRange(): void
    {
        /** @Given a money */
        $price = Money::of(amount: '1.00', currency: Currency::BRL);

        /** @Then an exception indicating the number of parts is thrown */
        $this->expectException(PartsOutOfRange::class);

        /** @When splitting it in zero parts */
        $price->split(parts: 0);
    }

    public function testHasSameCurrencyAsThenOnlyTheCurrencyCounts(): void
    {
        /** @Given a money */
        $money = Money::of(amount: '10.00', currency: Currency::BRL);

        /** @When comparing its currency with the one of another amount */
        $isSame = $money->hasSameCurrencyAs(other: Money::of(amount: '3.00', currency: Currency::BRL));

        /** @Then the amount does not matter */
        self::assertTrue($isSame);

        /** @And another currency is not the same */
        self::assertFalse(
            $money->hasSameCurrencyAs(other: Money::of(amount: '10.00', currency: Currency::USD))
        );
    }

    public function testPlusWhenCurrenciesDifferThenCurrencyMismatch(): void
    {
        /** @Given a money in one currency */
        $price = Money::of(amount: '1.00', currency: Currency::BRL);

        /** @Then an exception that names both currencies is thrown */
        $this->expectException(CurrencyMismatch::class);
        $this->expectExceptionMessage('Expected money in <BRL>, but received <USD>.');

        /** @When adding a money in another one */
        $price->plus(addend: Money::of(amount: '1.00', currency: Currency::USD));
    }

    public function testMinusWhenCurrenciesDifferThenCurrencyMismatch(): void
    {
        /** @Given a money in one currency */
        $price = Money::of(amount: '1.00', currency: Currency::BRL);

        /** @Then an exception that names both currencies is thrown */
        $this->expectException(CurrencyMismatch::class);
        $this->expectExceptionMessage('Expected money in <BRL>, but received <USD>.');

        /** @When subtracting a money in another one */
        $price->minus(subtrahend: Money::of(amount: '1.00', currency: Currency::USD));
    }

    public function testDividedByWhenTheDivisorIsZeroThenDivisionByZero(): void
    {
        /** @Given a price */
        $price = Money::of(amount: '19.90', currency: Currency::BRL);

        /** @Then an exception naming the amount is thrown */
        $this->expectException(DivisionByZero::class);
        $this->expectExceptionMessage('Cannot divide <19.90> by zero.');

        /** @When dividing it by zero */
        $price->dividedBy(divisor: BigDecimal::of(value: 0), rounding: RoundingMode::HalfUp);
    }

    public function testOfWhenDigitsAreMissingThenTheyAreFilledWithZeros(): void
    {
        /** @Given an amount without fraction digits */
        $amount = '19';

        /** @When creating the money */
        $money = Money::of(amount: $amount, currency: Currency::BRL);

        /** @Then it has the fraction digits of the currency */
        self::assertSame('BRL 19.00', $money->toString());
    }

    public function testPlusWhenTheSumLeavesTheRangeThenAmountOutOfRange(): void
    {
        /** @Given the highest money */
        $highest = Money::fromMinorUnits(amount: PHP_INT_MAX, currency: Currency::BRL);

        /** @Then an exception that names the currency is thrown */
        $this->expectException(AmountOutOfRange::class);
        $this->expectExceptionMessage('The amount in <BRL> does not fit an integer of 64 bits in minor units.');

        /** @When adding one cent */
        $highest->plus(addend: Money::fromMinorUnits(amount: 1, currency: Currency::BRL));
    }

    public function testCompareToWhenCurrenciesDifferThenCurrencyMismatch(): void
    {
        /** @Given a money in one currency */
        $price = Money::of(amount: '1.00', currency: Currency::BRL);

        /** @Then an exception indicating the mismatch is thrown */
        $this->expectException(CurrencyMismatch::class);

        /** @When comparing it with a money in another one */
        $price->compareTo(other: Money::of(amount: '1.00', currency: Currency::USD));
    }

    #[DataProvider('minorUnitsDataProvider')]
    public function testFromMinorUnitsThenToMinorUnitsGivesTheSameInteger(
        string $expected,
        Currency $currency,
        int $minorUnits
    ): void {
        /** @Given an amount in the smallest unit of a currency */

        /** @When creating the money */
        $money = Money::fromMinorUnits(amount: $minorUnits, currency: $currency);

        /** @Then its text is the expected one */
        self::assertSame($expected, $money->toString());

        /** @And the same integer comes back */
        self::assertSame($minorUnits, $money->toMinorUnits());
    }

    #[DataProvider('roundingsDataProvider')]
    public function testMultipliedByWhenRoundingVariesThenItFollowsTheMode(
        int $expected,
        int $minorUnits,
        RoundingMode $rounding
    ): void {
        /** @Given an amount */
        $money = Money::fromMinorUnits(amount: $minorUnits, currency: Currency::BRL);

        /** @When taking a tenth of it */
        $tenth = $money->multipliedBy(rounding: $rounding, multiplier: BigDecimal::of(value: '0.1'));

        /** @Then it is rounded as the mode says */
        self::assertSame($expected, $tenth->toMinorUnits());

        /** @And the exact calculation of math gives the same */
        self::assertTrue($tenth->equals(other: Money::fromDecimal(
            amount: $money->amount()->multipliedBy(multiplier: BigDecimal::of(value: '0.1')),
            currency: Currency::BRL,
            rounding: $rounding
        )));
    }

    public function testSplitWhenMoneyIsNegativeThenTheLargerPartsComeFirst(): void
    {
        /** @Given a refund that does not divide evenly */
        $refund = Money::of(amount: '-0.04', currency: Currency::BRL);

        /** @When splitting it in three */
        $parts = $refund->split(parts: 3);

        /** @Then the larger magnitudes come first */
        self::assertSame(
            [-2, -1, -1],
            $parts->map(static fn(Money $part): int => $part->toMinorUnits())->toArray()
        );
    }

    #[DataProvider('refusedAmountsDataProvider')]
    public function testOfWhenTextIsNotAnAmountOfTheCurrencyThenInvalidAmount(
        string $amount,
        string $message,
        Currency $currency
    ): void {
        /** @Given a text that the currency refuses */

        /** @Then an exception that names the text and the currency is thrown */
        $this->expectException(InvalidAmount::class);
        $this->expectExceptionMessage($message);

        /** @When creating the money */
        Money::of(amount: $amount, currency: $currency);
    }

    public function testOfWhenTheAmountDoesNotFitAnIntegerThenAmountOutOfRange(): void
    {
        /** @Given an amount one cent above the highest money */
        $amount = '92233720368547758.08';

        /** @Then an exception indicating the range is thrown */
        $this->expectException(AmountOutOfRange::class);

        /** @When creating the money */
        Money::of(amount: $amount, currency: Currency::BRL);
    }

    public function testDividedByWhenTheQuotientLeavesTheRangeThenAmountOutOfRange(): void
    {
        /** @Given the lowest money */
        $lowest = Money::fromMinorUnits(amount: PHP_INT_MIN, currency: Currency::BRL);

        /** @Then an exception indicating the range is thrown */
        $this->expectException(AmountOutOfRange::class);

        /** @When dividing it by minus one */
        $lowest->dividedBy(divisor: BigDecimal::of(value: -1), rounding: RoundingMode::Down);
    }

    #[DataProvider('longMultipliersDataProvider')]
    public function testMultipliedByWhenThePartialProductIsLargeThenTheResultIsExact(
        string $expected,
        string $amount,
        string $multiplier
    ): void {
        /** @Given an amount */
        $money = Money::of(amount: $amount, currency: Currency::BRL);

        /** @When multiplying it by a number with many digits */
        $product = $money->multipliedBy(
            rounding: RoundingMode::HalfUp,
            multiplier: BigDecimal::of(value: $multiplier)
        );

        /** @Then no digit is lost before the rounding */
        self::assertSame($expected, $product->toString());
    }

    public function testMultipliedByWhenTheProductLeavesTheRangeThenAmountOutOfRange(): void
    {
        /** @Given the highest money */
        $highest = Money::fromMinorUnits(amount: PHP_INT_MAX, currency: Currency::BRL);

        /** @Then an exception indicating the range is thrown */
        $this->expectException(AmountOutOfRange::class);

        /** @When doubling it */
        $highest->multipliedBy(rounding: RoundingMode::Down, multiplier: BigDecimal::of(value: 2));
    }

    #[DataProvider('divisorsDataProvider')]
    public function testDividedByWhenTheDivisorVariesThenTheQuotientIsExactBeforeTheRounding(
        string $amount,
        Number $divisor,
        string $expected
    ): void {
        /** @Given a money */
        $money = Money::of(amount: $amount, currency: Currency::BRL);

        /** @When dividing it */
        $quotient = $money->dividedBy(divisor: $divisor, rounding: RoundingMode::HalfUp);

        /** @Then only the rounding discards digits */
        self::assertSame($expected, $quotient->toString());
    }

    public static function signsDataProvider(): array
    {
        return [
            'zero'     => ['amount' => '0', 'expected' => [false, true, false]],
            'negative' => ['amount' => '-0.01', 'expected' => [true, false, false]],
            'positive' => ['amount' => '0.01', 'expected' => [false, false, true]]
        ];
    }

    public static function divisorsDataProvider(): array
    {
        return [
            'decimal'           => [
                'amount'   => '10.00',
                'divisor'  => BigDecimal::of(value: '0.75'),
                'expected' => 'BRL 13.33'
            ],
            'fraction'          => [
                'amount'   => '10.00',
                'divisor'  => BigRational::of(value: '2/3'),
                'expected' => 'BRL 15.00'
            ],
            'negative fraction' => [
                'amount'   => '10.00',
                'divisor'  => BigRational::of(value: '-2/3'),
                'expected' => 'BRL -15.00'
            ],
            'above 64 bits'     => [
                'amount'   => '90000000000000.00',
                'divisor'  => BigDecimal::of(value: '-3.00000000000000000000'),
                'expected' => 'BRL -30000000000000.00'
            ]
        ];
    }

    public static function roundingsDataProvider(): array
    {
        return [
            'up'                       => ['expected' => 3, 'minorUnits' => 21, 'rounding' => RoundingMode::Up],
            'down'                     => ['expected' => 2, 'minorUnits' => 29, 'rounding' => RoundingMode::Down],
            'exact'                    => ['expected' => 2, 'minorUnits' => 20, 'rounding' => RoundingMode::Up],
            'half up'                  => ['expected' => 3, 'minorUnits' => 25, 'rounding' => RoundingMode::HalfUp],
            'below half'               => ['expected' => 2, 'minorUnits' => 24, 'rounding' => RoundingMode::HalfUp],
            'half down'                => ['expected' => 2, 'minorUnits' => 25, 'rounding' => RoundingMode::HalfDown],
            'above half'               => ['expected' => 3, 'minorUnits' => 26, 'rounding' => RoundingMode::HalfDown],
            'negative up'              => ['expected' => -3, 'minorUnits' => -21, 'rounding' => RoundingMode::Up],
            'negative floor'           => ['expected' => -3, 'minorUnits' => -21, 'rounding' => RoundingMode::Floor],
            'negative ceiling'         => ['expected' => -2, 'minorUnits' => -29, 'rounding' => RoundingMode::Ceiling],
            'half even to even'        => ['expected' => 2, 'minorUnits' => 25, 'rounding' => RoundingMode::HalfEven],
            'half even from odd'       => ['expected' => 4, 'minorUnits' => 35, 'rounding' => RoundingMode::HalfEven],
            'negative half up'         => ['expected' => -3, 'minorUnits' => -25, 'rounding' => RoundingMode::HalfUp],
            'negative below half'      => ['expected' => -2, 'minorUnits' => -24, 'rounding' => RoundingMode::HalfUp],
            'zero to the unit, floor'  => ['expected' => -1, 'minorUnits' => -1, 'rounding' => RoundingMode::Floor],
            'zero to the unit, ceiling' => ['expected' => 1, 'minorUnits' => 1, 'rounding' => RoundingMode::Ceiling]
        ];
    }

    public static function minorUnitsDataProvider(): array
    {
        return [
            'two digits'   => ['expected' => 'BRL 19.90', 'currency' => Currency::BRL, 'minorUnits' => 1990],
            'no digits'    => ['expected' => 'JPY 500', 'currency' => Currency::JPY, 'minorUnits' => 500],
            'three digits' => ['expected' => 'KWD -0.005', 'currency' => Currency::KWD, 'minorUnits' => -5],
            'cents only'   => ['expected' => 'BRL -0.99', 'currency' => Currency::BRL, 'minorUnits' => -99]
        ];
    }

    public static function comparisonsDataProvider(): array
    {
        return [
            'less'    => ['first' => '1', 'second' => '2', 'expected' => [-1, true, true, false, false]],
            'equal'   => ['first' => '2', 'second' => '2', 'expected' => [0, false, true, false, true]],
            'greater' => ['first' => '10', 'second' => '2', 'expected' => [1, false, false, true, true]]
        ];
    }

    public static function refusedAmountsDataProvider(): array
    {
        return [
            'not a number'          => [
                'amount'   => "R$ 10\n",
                'message'  => 'Amount <R$ 10\n> is not a number with up to 2 fraction digits, as <BRL> requires.',
                'currency' => Currency::BRL
            ],
            'more fraction digits'  => [
                'amount'   => '19.901',
                'message'  => 'Amount <19.901> is not a number with up to 2 fraction digits, as <BRL> requires.',
                'currency' => Currency::BRL
            ],
            'fraction not accepted' => [
                'amount'   => '10.5',
                'message'  => 'Amount <10.5> is not a number with up to 0 fraction digits, as <JPY> requires.',
                'currency' => Currency::JPY
            ]
        ];
    }

    public static function writtenAmountsDataProvider(): array
    {
        return [
            'exponent'            => ['expected' => 1500, 'amount' => '1.5e1', 'currency' => Currency::BRL],
            'plus sign'           => ['expected' => 1990, 'amount' => '+19.90', 'currency' => Currency::BRL],
            'four digits'         => ['expected' => 12345, 'amount' => '1.2345', 'currency' => Currency::CLF],
            'highest money'       => [
                'expected' => PHP_INT_MAX,
                'amount'   => '92233720368547758.07',
                'currency' => Currency::BRL
            ],
            'negative cents'      => ['expected' => -5, 'amount' => '-0.05', 'currency' => Currency::BRL],
            'zeros in excess'     => ['expected' => 1990, 'amount' => '19.9000', 'currency' => Currency::BRL],
            'point at the end'    => ['expected' => 1900, 'amount' => '19.', 'currency' => Currency::BRL],
            'without whole part'  => ['expected' => 50, 'amount' => '.5', 'currency' => Currency::BRL],
            'digits still filled' => ['expected' => 1990, 'amount' => '19.9', 'currency' => Currency::BRL]
        ];
    }

    public static function longMultipliersDataProvider(): array
    {
        return [
            'both above 64 bits'        => [
                'expected'   => 'BRL 30000000000000.00',
                'amount'     => '90000000000000.00',
                'multiplier' => '0.33333333333333333333'
            ],
            'numerator above 64 bits'   => [
                'expected'   => 'BRL 30000000000000.00',
                'amount'     => '90000000000000.00',
                'multiplier' => '0.333333333333333333'
            ],
            'denominator above 64 bits' => [
                'expected'   => 'BRL 0.00',
                'amount'     => '90.00',
                'multiplier' => '0.00000000000000000001'
            ]
        ];
    }
}
