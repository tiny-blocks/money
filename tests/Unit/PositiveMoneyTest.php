<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Money\Unit;

use PHPUnit\Framework\TestCase;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Money\Exceptions\NonPositiveAmount;
use TinyBlocks\Money\Money;
use TinyBlocks\Money\PositiveMoney;

final class PositiveMoneyTest extends TestCase
{
    public function testPlusThenTheSumKeepsTheKind(): void
    {
        /** @Given an amount */
        $price = PositiveMoney::of(amount: '19.90', currency: Currency::BRL);

        /** @When adding another one */
        $total = $price->plus(addend: PositiveMoney::fromMinorUnits(amount: 10, currency: Currency::BRL));

        /** @Then the sum is of the same kind */
        self::assertTrue($total->equals(other: PositiveMoney::of(amount: '20.00', currency: Currency::BRL)));
    }

    public function testToMoneyThenACalculationComesBackWithFrom(): void
    {
        /** @Given an amount */
        $price = PositiveMoney::of(amount: '19.90', currency: Currency::BRL);

        /** @When calculating with it as a money */
        $total = PositiveMoney::from(amount: $price->toMoney()->times(quantity: 2));

        /** @Then the result is of the same kind */
        self::assertSame('BRL 39.80', $total->toString());
    }

    public function testOfWhenTheSignIsRefusedThenNonPositiveAmount(): void
    {
        /** @Given an amount that this kind refuses */
        $amount = '0';

        /** @Then an exception that names the amount is thrown */
        $this->expectException(NonPositiveAmount::class);
        $this->expectExceptionMessage('Amount <BRL 0.00> must be greater than zero.');

        /** @When creating the money */
        PositiveMoney::of(amount: $amount, currency: Currency::BRL);
    }

    public function testFromMinorUnitsWhenAmountIsOneCentThenItIsAccepted(): void
    {
        /** @Given the lowest amount above zero */
        $minorUnits = 1;

        /** @When creating the money */
        $charge = PositiveMoney::fromMinorUnits(amount: $minorUnits, currency: Currency::BRL);

        /** @Then it is one cent */
        self::assertSame('BRL 0.01', $charge->toString());
    }
}
