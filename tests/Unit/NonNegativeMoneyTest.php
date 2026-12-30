<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Money\Unit;

use PHPUnit\Framework\TestCase;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Money\Exceptions\NegativeAmount;
use TinyBlocks\Money\Money;
use TinyBlocks\Money\NonNegativeMoney;

final class NonNegativeMoneyTest extends TestCase
{
    public function testPlusThenTheSumKeepsTheKind(): void
    {
        /** @Given an amount */
        $price = NonNegativeMoney::of(amount: '19.90', currency: Currency::BRL);

        /** @When adding another one */
        $total = $price->plus(addend: NonNegativeMoney::fromMinorUnits(amount: 10, currency: Currency::BRL));

        /** @Then the sum is of the same kind */
        self::assertTrue($total->equals(other: NonNegativeMoney::of(amount: '20.00', currency: Currency::BRL)));
    }

    public function testOfWhenTheSignIsRefusedThenNegativeAmount(): void
    {
        /** @Given an amount that this kind refuses */
        $amount = '-0.01';

        /** @Then an exception that names the amount is thrown */
        $this->expectException(NegativeAmount::class);
        $this->expectExceptionMessage('Amount <BRL -0.01> must not be negative.');

        /** @When creating the money */
        NonNegativeMoney::of(amount: $amount, currency: Currency::BRL);
    }

    public function testToMoneyThenACalculationComesBackWithFrom(): void
    {
        /** @Given an amount */
        $price = NonNegativeMoney::of(amount: '19.90', currency: Currency::BRL);

        /** @When calculating with it as a money */
        $total = NonNegativeMoney::from(amount: $price->toMoney()->times(quantity: 2));

        /** @Then the result is of the same kind */
        self::assertSame('BRL 39.80', $total->toString());
    }

    public function testFromMinorUnitsWhenAmountIsZeroThenItIsAccepted(): void
    {
        /** @Given the minor units of a free price */
        $minorUnits = 0;

        /** @When creating the money */
        $price = NonNegativeMoney::fromMinorUnits(amount: $minorUnits, currency: Currency::BRL);

        /** @Then it is zero */
        self::assertTrue($price->isZero());
    }
}
