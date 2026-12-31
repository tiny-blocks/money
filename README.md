# Money

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/money/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Money](#money-1)
    + [Monies](#monies)
    + [PositiveMoney](#positivemoney)
    + [NonNegativeMoney](#nonnegativemoney)
    + [Monetary](#monetary)
    + [ExchangeRate](#exchangerate)
    + [CurrencyConverter](#currencyconverter)
    + [ExchangeRateProvider](#exchangerateprovider)
    + [InMemoryExchangeRateProvider](#inmemoryexchangerateprovider)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

[Money](https://tiny-blocks.github.io/money/) represents and calculates amounts in a currency. An amount always has the
fraction digits that ISO 4217 defines, never mixes currencies, and is never rounded unless you say how. No calculation
goes through a `float`.

The numbers come from [tiny-blocks/math](https://github.com/tiny-blocks/math), and the currencies from
[tiny-blocks/currency](https://github.com/tiny-blocks/currency).

## Installation

```bash
composer require tiny-blocks/money
```

## How to use

Take a discount from a price, and charge the rest in installments that add up to it.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\Money;

$price = Money::of(amount: '149.90', currency: Currency::BRL);
$discount = $price->portion(rounding: RoundingMode::HalfUp, percentage: Percentage::of(value: '15%'));
$total = $price->minus(subtrahend: $discount);

$discount->toString(); # BRL 22.49
$total->toString();    # BRL 127.41

$installments = $total->split(parts: 2);

$installments->first()->toString();                                   # BRL 63.71
$installments->last()->toString();                                    # BRL 63.70
$installments->total(currency: Currency::BRL)->equals(other: $total); # true
```

The short examples below use these variables, the classes of `TinyBlocks\Money`, the numbers of `TinyBlocks\Math`, and
`TinyBlocks\Currency\Currency`.

The exceptions are in `TinyBlocks\Money\Exceptions`. All of them implement `MoneyFailure`, so one `catch` handles them.
Those that come from `tiny-blocks/math` are in `TinyBlocks\Math\Exceptions`, and implement `MathFailure`.

### Money

An amount in a currency. It may be negative, as in a refund or a debt. When it must not be, use
[PositiveMoney](#positivemoney) or [NonNegativeMoney](#nonnegativemoney).

It implements [Monetary](#monetary), and has the methods of that interface too, which read, compare, and convert to
text. Every calculation returns a new `Money`.

An amount is an integer of 64 bits in the smallest unit of the currency, so in `BRL` it goes up to 92 quadrillion. A
text or a calculation that leaves this range raises `AmountOutOfRange`.

[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) reads the JSON form that [Monetary::toJson](#monetarytojson)
writes, alone or inside another object, and applies the rules of [Money::of](#moneyof).

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Money\Money;

$source = '{"amount":"149.90","currency":"BRL"}';

Mapper::create()->toObject(type: Money::class, source: $source)->toString(); # BRL 149.90
```

#### Money::of

Reads the text of an amount, in the unit of the currency. Missing fraction digits are filled with zeros.

```php
Money::of(amount: '19.9', currency: Currency::BRL)->toString(); # BRL 19.90
Money::of(amount: '500', currency: Currency::JPY)->toString();  # JPY 500
```

Raises `InvalidAmount` when the text is not a number, or has more fraction digits than the currency, such as `19.901` in
`BRL`.

#### Money::fromMinorUnits

Reads an integer in the smallest unit of the currency, the form that payment APIs and database columns use.

```php
Money::fromMinorUnits(amount: 1990, currency: Currency::BRL)->toString(); # BRL 19.90
Money::fromMinorUnits(amount: 1990, currency: Currency::JPY)->toString(); # JPY 1990
```

#### Money::fromDecimal

Rounds the result of a calculation of `tiny-blocks/math` to the fraction digits of the currency.

```php
$decimal = BigDecimal::of(value: '10.125');
Money::fromDecimal(amount: $decimal, currency: Currency::BRL, rounding: RoundingMode::HalfUp)->toString(); # BRL 10.13
```

#### Money::zero

Creates an amount of zero.

```php
Money::zero(currency: Currency::BRL)->toString(); # BRL 0.00
```

#### Money::plus

Adds another amount, exactly.

```php
$price->plus(addend: Money::of(amount: '0.10', currency: Currency::BRL))->toString(); # BRL 150.00
```

Raises `CurrencyMismatch` when the currencies differ.

#### Money::minus

Subtracts another amount, exactly.

```php
$price->minus(subtrahend: Money::of(amount: '150', currency: Currency::BRL))->toString(); # BRL -0.10
```

Raises `CurrencyMismatch` when the currencies differ.

#### Money::times

Multiplies by a quantity, exactly.

```php
$price->times(quantity: 3)->toString(); # BRL 449.70
```

#### Money::multipliedBy

Multiplies by any number of `tiny-blocks/math` and rounds once, at the end.

```php
$rate = BigRational::of(value: '2/3');
$price->multipliedBy(rounding: RoundingMode::HalfUp, multiplier: $rate)->toString(); # BRL 99.93
```

A fraction also gives a proportional amount, such as 12 days left in a cycle of 30. The rounding decides who keeps the
cent.

```php
$remaining = BigRational::of(value: '12/30');
$price->multipliedBy(rounding: RoundingMode::Down, multiplier: $remaining)->toString(); # BRL 59.96
```

#### Money::dividedBy

Divides by any number of `tiny-blocks/math` and rounds once, for a unit price or an average. The rounded parts may not
add up to the amount, so use [Money::split](#moneysplit) for installments.

```php
$price->dividedBy(divisor: BigDecimal::of(value: 12), rounding: RoundingMode::HalfUp)->toString(); # BRL 12.49
```

Raises `DivisionByZero`, of `tiny-blocks/math`, when the divisor is zero.

#### Money::portion

Returns the part that a percentage represents. To get what is left, subtract the part from the amount, as the main
example does, so both always add up to it.

```php
$price->portion(rounding: RoundingMode::Down, percentage: Percentage::of(value: '15%'))->toString(); # BRL 22.48
```

#### Money::negated

Returns the amount with the opposite sign.

```php
$price->negated()->toString(); # BRL -149.90
```

#### Money::absolute

Returns the amount without its sign.

```php
$price->negated()->absolute()->toString(); # BRL 149.90
```

#### Money::split

Divides into equal parts that always add up to the amount. They differ by one minor unit at most, and the larger ones
come first. The result is a [Monies](#monies).

```php
Money::of(amount: '100', currency: Currency::BRL)->split(parts: 3)->first()->toString(); # BRL 33.34
```

Raises `PartsOutOfRange`, of `tiny-blocks/math`, when there is less than one part.

#### Money::allocate

Divides in proportion to weights, in the same order. The parts always add up to the amount, and the cents left over go
to the parts that lost the largest fraction, or to the first one in a tie. The result is a [Monies](#monies).

```php
$shares = Money::of(amount: '0.05', currency: Currency::BRL)->allocate(weights: BigDecimals::of(3, 7));
$shares->first()->toString(); # BRL 0.02
$shares->last()->toString();  # BRL 0.03
```

Raises `NegativeWeight` for a negative weight, and `DivisionByZero` when the weights sum to zero. Both are of
`tiny-blocks/math`.

#### Money::convertedAt

Converts to the other currency of an [ExchangeRate](#exchangerate), in either direction, and rounds once to the fraction
digits of that currency.

```php
$rate = ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL);
$price->convertedAt(rate: $rate, rounding: RoundingMode::HalfUp)->toString(); # USD 27.76
```

Raises `CurrencyMismatch` when the money has none of the two currencies.

#### Money::isNegative

Tells whether the amount is below zero.

```php
$total->minus(subtrahend: $price)->isNegative(); # true
```

#### Money::isPositive

Tells whether the amount is above zero.

```php
$price->isPositive(); # true
```

### Monies

The collection that [Money::split](#moneysplit) and [Money::allocate](#moneyallocate) return. Create your own from the
lines of an order, for example. It has every method of `Collection`, from
[tiny-blocks/collection](https://github.com/tiny-blocks/collection).

```php
Monies::createFrom(elements: [$price, $discount])->lowest()->toString(); # BRL 22.49
```

#### Monies::total

Returns the sum of the amounts. It receives the currency because a collection without amounts has none, and its total is
zero.

```php
Monies::createFrom(elements: [$price, $discount])->total(currency: Currency::BRL)->toString(); # BRL 172.39
```

Raises `CurrencyMismatch` when an amount has another currency, and `AmountOutOfRange` when the sum leaves the range of
[Money](#money-1).

### PositiveMoney

An amount above zero, such as a charge or a payment. It makes the rule part of the signature, so a method that receives
a `PositiveMoney` never gets zero or a debt.

It implements [Monetary](#monetary), and has the methods of that interface too. Only `plus` keeps the type. The other
calculations can change the sign, so they belong to [Money](#money-1). Go there with
[Monetary::toMoney](#monetarytomoney), and come back with [PositiveMoney::from](#positivemoneyfrom), which checks the
rule again.

```php
$charge = PositiveMoney::of(amount: '49.90', currency: Currency::BRL);
PositiveMoney::from(amount: $charge->toMoney()->times(quantity: 3))->toString(); # BRL 149.70
```

Every method that creates one raises `NonPositiveAmount` when the amount is zero or negative.

#### PositiveMoney::of

Reads the text of an amount, by the rules and with the exceptions of [Money::of](#moneyof).

```php
PositiveMoney::of(amount: '49.90', currency: Currency::BRL)->toString(); # BRL 49.90
```

#### PositiveMoney::fromMinorUnits

Reads an integer in the smallest unit of the currency, as [Money::fromMinorUnits](#moneyfromminorunits) does.

```php
PositiveMoney::fromMinorUnits(amount: 4990, currency: Currency::BRL)->toString(); # BRL 49.90
```

#### PositiveMoney::from

Creates it from any [Monetary](#monetary), such as the result of a calculation.

```php
PositiveMoney::from(amount: $total)->toString(); # BRL 127.41
```

#### PositiveMoney::plus

Adds another `PositiveMoney`, exactly.

```php
$charge = PositiveMoney::of(amount: '49.90', currency: Currency::BRL);
$charge->plus(addend: $charge)->toString(); # BRL 99.80
```

Raises `CurrencyMismatch` when the currencies differ, and `AmountOutOfRange` when the sum leaves the range of
[Money](#money-1).

### NonNegativeMoney

An amount of zero or more, such as a price that may be free. It works as [PositiveMoney](#positivemoney) does, and also
accepts zero.

It implements [Monetary](#monetary), and has the methods of that interface too. Every method that creates one raises
`NegativeAmount` when the amount is negative.

#### NonNegativeMoney::of

Reads the text of an amount, by the rules and with the exceptions of [Money::of](#moneyof).

```php
NonNegativeMoney::of(amount: '0', currency: Currency::BRL)->toString(); # BRL 0.00
```

#### NonNegativeMoney::fromMinorUnits

Reads an integer in the smallest unit of the currency, as [Money::fromMinorUnits](#moneyfromminorunits) does.

```php
NonNegativeMoney::fromMinorUnits(amount: 0, currency: Currency::BRL)->toString(); # BRL 0.00
```

#### NonNegativeMoney::from

Creates it from any [Monetary](#monetary), such as the result of a calculation.

```php
NonNegativeMoney::from(amount: $price->minus(subtrahend: $price))->toString(); # BRL 0.00
```

#### NonNegativeMoney::plus

Adds another `NonNegativeMoney`, exactly.

```php
$shipping = NonNegativeMoney::of(amount: '12.50', currency: Currency::BRL);
$shipping->plus(addend: $shipping)->toString(); # BRL 25.00
```

Raises `CurrencyMismatch` when the currencies differ, and `AmountOutOfRange` when the sum leaves the range of
[Money](#money-1).

### Monetary

The interface of [Money](#money-1), [PositiveMoney](#positivemoney), and [NonNegativeMoney](#nonnegativemoney). The
calculations and the comparisons take any of them.

```php
$charge = PositiveMoney::of(amount: '49.90', currency: Currency::BRL);
$price->minus(subtrahend: $charge)->toString(); # BRL 100.00
$charge->isLessThan(other: $price);             # true
```

**Do not use `==`, `<`, or `>` on these objects**, because PHP compares their internal state.

#### Monetary::amount

Returns the amount as a `BigDecimal` of `tiny-blocks/math`, with the fraction digits of the currency.

```php
$price->amount()->toString(); # 149.90
```

#### Monetary::currency

Returns the currency.

```php
$price->currency(); # Currency::BRL
```

#### Monetary::isZero

Tells whether the amount is zero.

```php
$price->isZero(); # false
```

#### Monetary::hasSameCurrencyAs

Tells whether the other amount has the same currency.

```php
$price->hasSameCurrencyAs(other: $discount); # true
```

#### Monetary::equals

Tells whether two instances have the same type, the same amount, and the same currency. Two instances of different types
are never equal, even with the same amount. Compare them with [Monetary::compareTo](#monetarycompareto).

```php
$price->equals(other: Money::fromMinorUnits(amount: 14990, currency: Currency::BRL)); # true
$price->equals(other: PositiveMoney::from(amount: $price));                           # false
```

#### Monetary::hashCode

Returns the same text for equal instances.

```php
$price->hashCode() === Money::of(amount: '149.9', currency: Currency::BRL)->hashCode(); # true
```

#### Monetary::compareTo

Returns a negative number, zero, or a positive number, ready for `usort`.

```php
$discount->compareTo(other: $price); # -1
```

Raises `CurrencyMismatch` when the currencies differ.

#### Monetary::isLessThan

Tells whether this amount is below the other one.

```php
$discount->isLessThan(other: $price); # true
```

Raises `CurrencyMismatch` when the currencies differ.

#### Monetary::isLessThanOrEqualTo

Tells whether this amount is not above the other one.

```php
$total->isLessThanOrEqualTo(other: $price); # true
```

Raises `CurrencyMismatch` when the currencies differ.

#### Monetary::isGreaterThan

Tells whether this amount is above the other one.

```php
$price->isGreaterThan(other: $total); # true
```

Raises `CurrencyMismatch` when the currencies differ.

#### Monetary::isGreaterThanOrEqualTo

Tells whether this amount is not below the other one.

```php
$price->isGreaterThanOrEqualTo(other: $price); # true
```

Raises `CurrencyMismatch` when the currencies differ.

#### Monetary::toMoney

Returns the same amount as a [Money](#money-1), which has the calculations.

```php
PositiveMoney::of(amount: '49.90', currency: Currency::BRL)->toMoney()->negated()->toString(); # BRL -49.90
```

#### Monetary::toMinorUnits

Returns the amount as an integer in the smallest unit of the currency.

```php
$price->toMinorUnits(); # 14990
```

#### Monetary::toString

Returns the currency code and the amount, for logs and messages. It does not follow the format of a country.

```php
$price->toString(); # BRL 149.90
```

To show it to a person, take the fraction digits from the currency. Do not divide by 100, because the yen has no cents
and the Kuwaiti dinar has three digits.

```php
$balance = Money::of(amount: '1234.56', currency: Currency::BRL);
$digits = $balance->currency()->fractionDigits();
number_format($balance->amount()->toFloat(), $digits, decimal_separator: ',', thousands_separator: '.'); # 1.234,56
```

#### Monetary::toJson

Returns the text that `json_encode` and [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) write. The amount is
text, because a JSON number can lose digits.

```php
$price->toJson(); # {"amount":"149.90","currency":"BRL"}
```

### ExchangeRate

How much one unit of the base currency is worth in the quote currency, in the order that the market writes the pair.
[Money::convertedAt](#moneyconvertedat) uses it in both directions.

```php
$dollars = Money::of(amount: '10.00', currency: Currency::USD);
$rate = ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL);
$dollars->convertedAt(rate: $rate, rounding: RoundingMode::HalfUp)->toString(); # BRL 54.00
```

It implements `ValueObject`, of [tiny-blocks/value-object](https://github.com/tiny-blocks/value-object), so it also has
`equals` and `hashCode`.

The examples of its methods use this `$rate`.

#### ExchangeRate::of

Creates a rate from its text.

```php
ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL)->toString(); # USD/BRL 5.40
```

Raises `InvalidExchangeRate` when the rate is not a number above zero, or when both currencies are the same.

#### ExchangeRate::base

Returns the currency that is worth the rate.

```php
$rate->base(); # Currency::USD
```

#### ExchangeRate::quote

Returns the currency of the rate.

```php
$rate->quote(); # Currency::BRL
```

#### ExchangeRate::rate

Returns the rate as a `BigDecimal` of `tiny-blocks/math`.

```php
$rate->rate()->toString(); # 5.40
```

#### ExchangeRate::oppositeOf

Returns the other currency of the pair.

```php
$rate->oppositeOf(currency: Currency::BRL); # Currency::USD
```

Raises `CurrencyMismatch` when the currency is not in the pair.

#### ExchangeRate::toString

Returns the pair and the rate, for logs and messages.

```php
$rate->toString(); # USD/BRL 5.40
```

#### ExchangeRate::toJson

Returns the text that `json_encode` and `tiny-blocks/mapper` write.

```php
$rate->toJson(); # {"base":"USD","rate":"5.40","quote":"BRL"}
```

### CurrencyConverter

Finds the rate for you. Inject it where you convert, with a source of rates, which is an
[ExchangeRateProvider](#exchangerateprovider), and the pivot, which is the currency that the source quotes the others
against.

A bank buys and sells at different rates. To charge that difference, give each direction its own
[ExchangeRate](#exchangerate), because the one in the direction of the conversion comes first.

#### CurrencyConverter::convert

Converts an amount to a currency. It uses the pair in either direction, and otherwise goes through the pivot, as from
`USD` to `EUR` below. The result is rounded only at the end.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Currency\Currency;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\CurrencyConverter;
use TinyBlocks\Money\ExchangeRate;
use TinyBlocks\Money\InMemoryExchangeRateProvider;
use TinyBlocks\Money\Money;

$converter = new CurrencyConverter(
    pivot: Currency::BRL,
    rates: InMemoryExchangeRateProvider::from(
        ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL),
        ExchangeRate::of(base: Currency::EUR, rate: '6.30', quote: Currency::BRL)
    )
);

$dollars = Money::of(amount: '10.00', currency: Currency::USD);

$converter->convert(money: $dollars, target: Currency::EUR, rounding: RoundingMode::HalfUp)->toString(); # EUR 8.57
```

An amount that already has the currency comes back the same.

Raises `ExchangeRateNotFound` when no rate leads to the currency, and `AmountOutOfRange` when the result leaves the
range of [Money](#money-1).

### ExchangeRateProvider

The interface of a source of rates. Implement it to read an API or a table:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Currency\Currency;
use TinyBlocks\Money\ExchangeRate;
use TinyBlocks\Money\ExchangeRateProvider;

final readonly class DailyExchangeRateProvider implements ExchangeRateProvider
{
    public function __construct(private PDO $connection)
    {
    }

    public function find(Currency $base, Currency $quote): ?ExchangeRate
    {
        $statement = $this->connection->prepare('SELECT rate FROM exchange_rates WHERE base = ? AND quote = ?');
        $statement->execute([$base->value, $quote->value]);
        $rate = $statement->fetchColumn();

        return is_string($rate) ? ExchangeRate::of(base: $base, rate: $rate, quote: $quote) : null;
    }
}
```

#### ExchangeRateProvider::find

Returns the rate of a pair, or `null` for a pair that the source does not have in this direction.
[CurrencyConverter](#currencyconverter) tries the opposite direction and the pivot.

```php
$provider = InMemoryExchangeRateProvider::from($rate);

$provider->find(base: Currency::USD, quote: Currency::BRL)?->rate()->toString(); # 5.40
$provider->find(base: Currency::BRL, quote: Currency::USD);                      # null
```

### InMemoryExchangeRateProvider

An [ExchangeRateProvider](#exchangerateprovider) with rates already loaded. Use it when the source gives every rate at
once, as a central bank does. It also serves the tests.

#### InMemoryExchangeRateProvider::from

Creates it from the rates. When a pair repeats, the last one counts.

```php
$rates = InMemoryExchangeRateProvider::from($rate);
$rates->find(base: Currency::USD, quote: Currency::BRL)->toString(); # USD/BRL 5.40
$rates->find(base: Currency::BRL, quote: Currency::USD);             # null
```

## FAQ

### 01. Which rounding should I use?

The one that your contract or your law names. `HalfUp` is the usual one for prices. `HalfEven` avoids a drift upward
when many rounded values are added.

### 02. Where do the rates come from?

From you. They change, and need a source that you trust, so the library has none. See
[ExchangeRateProvider](#exchangerateprovider).

## License

**Money** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
