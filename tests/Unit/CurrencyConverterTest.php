<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Money\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\CurrencyConverter;
use TinyBlocks\Money\Exceptions\ExchangeRateNotFound;
use TinyBlocks\Money\ExchangeRate;
use TinyBlocks\Money\InMemoryExchangeRateProvider;
use TinyBlocks\Money\Money;
use TinyBlocks\Money\PositiveMoney;

final class CurrencyConverterTest extends TestCase
{
    #[DataProvider('pathsDataProvider')]
    public function testConvertThenItUsesTheRatesThatTheSourceHas(
        Money $money,
        Currency $target,
        string $expected
    ): void {
        /** @Given a source that quotes in reais, and in dollars for the pound */
        $converter = new CurrencyConverter(
            pivot: Currency::BRL,
            rates: InMemoryExchangeRateProvider::from(
                ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL),
                ExchangeRate::of(base: Currency::EUR, rate: '6.30', quote: Currency::BRL),
                ExchangeRate::of(base: Currency::GBP, rate: '1.30', quote: Currency::USD),
                ExchangeRate::of(base: Currency::GBP, rate: '7.29', quote: Currency::BRL),
                ExchangeRate::of(base: Currency::BRL, rate: '0.12', quote: Currency::GBP)
            )
        );

        /** @When converting the money */
        $converted = $converter->convert(money: $money, target: $target, rounding: RoundingMode::HalfUp);

        /** @Then the result is rounded once, at the end */
        self::assertSame($expected, $converted->toString());
    }

    public function testConvertWhenAPairRepeatsThenTheLastRateCounts(): void
    {
        /** @Given a source with two rates for the same pair */
        $converter = new CurrencyConverter(
            pivot: Currency::BRL,
            rates: InMemoryExchangeRateProvider::from(
                ExchangeRate::of(base: Currency::USD, rate: '5.00', quote: Currency::BRL),
                ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL)
            )
        );

        /** @When converting an amount that must be above zero */
        $converted = $converter->convert(
            money: PositiveMoney::of(amount: '10.00', currency: Currency::USD),
            target: Currency::BRL,
            rounding: RoundingMode::HalfUp
        );

        /** @Then the last rate is used */
        self::assertSame('BRL 54.00', $converted->toString());
    }

    #[DataProvider('unreachablePairsDataProvider')]
    public function testConvertWhenNoRateLeadsToTheCurrencyThenExchangeRateNotFound(
        Currency $source,
        Currency $target,
        string $message
    ): void {
        /** @Given a source with one rate */
        $converter = new CurrencyConverter(
            pivot: Currency::BRL,
            rates: InMemoryExchangeRateProvider::from(
                ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL)
            )
        );

        /** @Then an exception that names both currencies is thrown */
        $this->expectException(ExchangeRateNotFound::class);
        $this->expectExceptionMessage($message);

        /** @When converting between currencies that it does not connect */
        $converter->convert(
            money: Money::fromMinorUnits(amount: 100, currency: $source),
            target: $target,
            rounding: RoundingMode::HalfUp
        );
    }

    public static function pathsDataProvider(): array
    {
        return [
            'same currency'          => [
                'money'    => Money::of(amount: '10.01', currency: Currency::CHF),
                'target'   => Currency::CHF,
                'expected' => 'CHF 10.01'
            ],
            'pair of the source'     => [
                'money'    => Money::of(amount: '10.00', currency: Currency::GBP),
                'target'   => Currency::USD,
                'expected' => 'USD 13.00'
            ],
            'pair in the direction'  => [
                'money'    => Money::of(amount: '10.00', currency: Currency::BRL),
                'target'   => Currency::GBP,
                'expected' => 'GBP 1.20'
            ],
            'opposite direction'     => [
                'money'    => Money::of(amount: '100.00', currency: Currency::BRL),
                'target'   => Currency::EUR,
                'expected' => 'EUR 15.87'
            ],
            'through the pivot'      => [
                'money'    => Money::of(amount: '100.00', currency: Currency::USD),
                'target'   => Currency::EUR,
                'expected' => 'EUR 85.71'
            ],
            'pivot without rounding' => [
                'money'    => Money::of(amount: '0.07', currency: Currency::EUR),
                'target'   => Currency::USD,
                'expected' => 'USD 0.08'
            ]
        ];
    }

    public static function unreachablePairsDataProvider(): array
    {
        return [
            'unknown source'       => [
                'source'  => Currency::JPY,
                'target'  => Currency::USD,
                'message' => 'No exchange rate leads from <JPY> to <USD>.'
            ],
            'unknown target'       => [
                'source'  => Currency::USD,
                'target'  => Currency::JPY,
                'message' => 'No exchange rate leads from <USD> to <JPY>.'
            ],
            'unknown to the pivot' => [
                'source'  => Currency::BRL,
                'target'  => Currency::JPY,
                'message' => 'No exchange rate leads from <BRL> to <JPY>.'
            ]
        ];
    }
}
