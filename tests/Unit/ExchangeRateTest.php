<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Money\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Math\Exceptions\NumberNotWellFormed;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Money\Exceptions\InvalidExchangeRate;
use TinyBlocks\Money\ExchangeRate;
use TinyBlocks\Money\Money;

final class ExchangeRateTest extends TestCase
{
    public function testOfThenThePairAndTheRateComeBack(): void
    {
        /** @Given the rate of the dollar in reais */
        $rate = ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL);

        /** @When writing it as text */
        $text = $rate->toString();

        /** @Then it is the pair of the market */
        self::assertSame('USD/BRL 5.40', $text);

        /** @And each part comes back */
        self::assertSame(
            [Currency::USD, '5.40', Currency::BRL],
            [$rate->base(), $rate->rate()->toString(), $rate->quote()]
        );
    }

    #[DataProvider('conversionsDataProvider')]
    public function testConvertedAtThenTheResultIsInTheOtherCurrency(
        Money $money,
        string $expected,
        ExchangeRate $rate
    ): void {
        /** @Given a money and a rate that has its currency */

        /** @When converting the money at the rate */
        $converted = $money->convertedAt(rate: $rate, rounding: RoundingMode::HalfUp);

        /** @Then the result is in the other currency */
        self::assertSame($expected, $converted->toString());
    }

    public function testOfWhenTheRateIsNotANumberThenTheReasonIsKept(): void
    {
        /** @Given a text with a comma */
        $text = '5,40';

        try {
            /** @When creating the rate */
            ExchangeRate::of(base: Currency::USD, rate: $text, quote: Currency::BRL);
            self::fail('InvalidExchangeRate was expected.');
        } catch (InvalidExchangeRate $exception) {
            /** @Then the message names the text */
            self::assertSame('Exchange rate <5,40> is not a number greater than zero.', $exception->getMessage());

            /** @And the previous exception has the reason */
            self::assertInstanceOf(NumberNotWellFormed::class, $exception->getPrevious());
        }
    }

    #[DataProvider('refusedRatesDataProvider')]
    public function testOfWhenTheRateIsNotAboveZeroThenInvalidExchangeRate(string $rate, string $message): void
    {
        /** @Given a rate that is not above zero */

        /** @Then an exception that names it is thrown */
        $this->expectException(InvalidExchangeRate::class);
        $this->expectExceptionMessage($message);

        /** @When creating the rate */
        ExchangeRate::of(base: Currency::USD, rate: $rate, quote: Currency::BRL);
    }

    public function testToObjectWhenMapperReadsARateThenItWritesTheSameText(): void
    {
        /** @Given the JSON of a rate */
        $source = '{"base":"USD","rate":"5.40","quote":"BRL"}';

        /** @When the mapper reads it */
        $rate = Mapper::create()->toObject(type: ExchangeRate::class, source: $source);

        /** @Then it writes the same text */
        self::assertSame($source, $rate->toJson());

        /** @And json_encode does too */
        self::assertSame($source, json_encode($rate));
    }

    public function testOfWhenBothCurrenciesAreTheSameThenInvalidExchangeRate(): void
    {
        /** @Given one currency only */
        $currency = Currency::BRL;

        /** @Then an exception that names it is thrown */
        $this->expectException(InvalidExchangeRate::class);
        $this->expectExceptionMessage('An exchange rate needs two different currencies, got <BRL> on both sides.');

        /** @When creating the rate */
        ExchangeRate::of(base: $currency, rate: '1', quote: $currency);
    }

    public function testConvertedAtWhenTheRateHasNotTheCurrencyThenCurrencyMismatch(): void
    {
        /** @Given a money in euros */
        $money = Money::of(amount: '10.00', currency: Currency::EUR);

        /** @Then an exception that names the currency is thrown */
        $this->expectException(CurrencyMismatch::class);
        $this->expectExceptionMessage('Expected money in <USD>, but received <EUR>.');

        /** @When converting it at a rate between other currencies */
        $money->convertedAt(
            rate: ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL),
            rounding: RoundingMode::HalfUp
        );
    }

    public static function conversionsDataProvider(): array
    {
        return [
            'from the base'        => [
                'money'    => Money::of(amount: '10.00', currency: Currency::USD),
                'expected' => 'BRL 54.00',
                'rate'     => ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL)
            ],
            'from the quote'       => [
                'money'    => Money::of(amount: '100.00', currency: Currency::BRL),
                'expected' => 'USD 18.52',
                'rate'     => ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL)
            ],
            'to fewer digits'      => [
                'money'    => Money::of(amount: '10.00', currency: Currency::USD),
                'expected' => 'JPY 1503',
                'rate'     => ExchangeRate::of(base: Currency::USD, rate: '150.25', quote: Currency::JPY)
            ],
            'to more digits'       => [
                'money'    => Money::of(amount: '1500', currency: Currency::JPY),
                'expected' => 'KWD 3.075',
                'rate'     => ExchangeRate::of(base: Currency::JPY, rate: '0.00205', quote: Currency::KWD)
            ],
            'with a large product' => [
                'money'    => Money::of(amount: '10000000000.00', currency: Currency::BRL),
                'expected' => 'USD 1851851851.85',
                'rate'     => ExchangeRate::of(base: Currency::USD, rate: '5.400000000000', quote: Currency::BRL)
            ]
        ];
    }

    public static function refusedRatesDataProvider(): array
    {
        return [
            'zero'         => ['rate' => '0', 'message' => 'Exchange rate <0> is not a number greater than zero.'],
            'negative'     => ['rate' => '-5', 'message' => 'Exchange rate <-5> is not a number greater than zero.'],
            'control byte' => ['rate' => "5\n", 'message' => 'Exchange rate <5\n> is not a number greater than zero.']
        ];
    }
}
