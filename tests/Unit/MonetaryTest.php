<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Money\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Money\Monetary;
use TinyBlocks\Money\Money;
use TinyBlocks\Money\NonNegativeMoney;
use TinyBlocks\Money\PositiveMoney;

final class MonetaryTest extends TestCase
{
    #[DataProvider('kindProvider')]
    public function testEqualsWhenTheKindDiffersThenOnlyTheComparisonAgrees(Monetary $amount): void
    {
        /** @Given an amount of BRL 19.90 of one kind */

        /** @When creating a money with the same amount */
        $money = Money::of(amount: '19.90', currency: Currency::BRL);

        /** @Then they are not equal, because the kinds differ */
        self::assertFalse($amount->equals(other: $money));

        /** @And they compare as the same amount */
        self::assertSame(0, $amount->compareTo(other: $money));
    }

    #[DataProvider('kindProvider')]
    public function testToObjectWhenMapperReadsAnAmountThenItWritesTheSameText(Monetary $amount): void
    {
        /** @Given the JSON of an amount */
        $source = '{"amount":"19.90","currency":"BRL"}';

        /** @When the mapper reads it */
        $actual = Mapper::create()->toObject(type: $amount::class, source: $source);

        /** @Then it is the same amount, of the same kind */
        self::assertTrue($amount->equals(other: $actual));

        /** @And it writes the same text */
        self::assertSame($source, $actual->toJson());

        /** @And json_encode writes it too */
        self::assertSame($source, json_encode($actual));
    }

    public static function kindProvider(): array
    {
        return [
            'Positive'     => ['amount' => PositiveMoney::of(amount: '19.90', currency: Currency::BRL)],
            'Non-negative' => ['amount' => NonNegativeMoney::of(amount: '19.90', currency: Currency::BRL)]
        ];
    }
}
