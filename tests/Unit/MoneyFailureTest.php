<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Money\Unit;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\CurrencyConverter;
use TinyBlocks\Money\Exceptions\MoneyFailure;
use TinyBlocks\Money\ExchangeRate;
use TinyBlocks\Money\InMemoryExchangeRateProvider;
use TinyBlocks\Money\Money;
use TinyBlocks\Money\NonNegativeMoney;
use TinyBlocks\Money\PositiveMoney;

final class MoneyFailureTest extends TestCase
{
    #[DataProvider('refusedOperations')]
    public function testOperationWhenRefusedThenMoneyFailure(Closure $operation): void
    {
        /** @Then an exception that implements the contract of the library is thrown */
        $this->expectException(MoneyFailure::class);

        /** @When running the operation */
        $operation();
    }

    public static function refusedOperations(): array
    {
        $dollar = Money::of(amount: '1.00', currency: Currency::USD);

        return [
            'Invalid amount'          => [
                'operation' => static fn(): Money => Money::of(amount: 'abc', currency: Currency::BRL)
            ],
            'Negative amount'         => [
                'operation' => static fn(): NonNegativeMoney => NonNegativeMoney::from(amount: $dollar->negated())
            ],
            'Currency mismatch'       => [
                'operation' => static fn(): Money => $dollar->plus(addend: Money::zero(currency: Currency::BRL))
            ],
            'Amount out of range'     => [
                'operation' => static fn(): Money => $dollar->times(quantity: PHP_INT_MAX)
            ],
            'Non positive amount'     => [
                'operation' => static fn(): PositiveMoney => PositiveMoney::from(amount: $dollar->negated())
            ],
            'Invalid exchange rate'   => [
                'operation' => static fn(): ExchangeRate => ExchangeRate::of(
                    base: Currency::USD,
                    rate: '0',
                    quote: Currency::BRL
                )
            ],
            'Exchange rate not found' => [
                'operation' => static fn(): Money => new CurrencyConverter(
                    pivot: Currency::BRL,
                    rates: InMemoryExchangeRateProvider::from()
                )->convert(money: $dollar, target: Currency::EUR, rounding: RoundingMode::HalfUp)
            ]
        ];
    }
}
