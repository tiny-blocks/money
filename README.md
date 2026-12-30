# Money

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/money/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating](#creating)
        - [of](#of)
        - [fromMinorUnits](#fromminorunits)
        - [fromDecimal](#fromdecimal)
        - [zero](#zero)
    + [Calculating](#calculating)
        - [plus and minus](#plus-and-minus)
        - [times](#times)
        - [multipliedBy](#multipliedby)
        - [dividedBy](#dividedby)
        - [portion](#portion)
        - [negated and absolute](#negated-and-absolute)
    + [Dividing](#dividing)
        - [split](#split)
        - [allocate](#allocate)
        - [Monies](#monies)
    + [Refusing a sign](#refusing-a-sign)
        - [PositiveMoney and NonNegativeMoney](#positivemoney-and-nonnegativemoney)
        - [Monetary](#monetary)
    + [Changing the currency](#changing-the-currency)
        - [ExchangeRate](#exchangerate)
        - [CurrencyConverter](#currencyconverter)
        - [Your source of rates](#your-source-of-rates)
    + [Comparing](#comparing)
        - [equals and hashCode](#equals-and-hashcode)
        - [compareTo and the order](#compareto-and-the-order)
        - [Sign and currency](#sign-and-currency)
    + [Reading and writing](#reading-and-writing)
        - [amount, currency, and toMinorUnits](#amount-currency-and-tominorunits)
        - [toString](#tostring)
        - [toJson](#tojson)
        - [Reading back](#reading-back)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

A `Money` is an amount in a currency. It always has the fraction digits that ISO 4217 defines, never mixes currencies,
and never rounds unless you say how. No calculation goes through a `float`.

The numbers come from [tiny-blocks/math](https://github.com/tiny-blocks/math), and the currencies from
[tiny-blocks/currency](https://github.com/tiny-blocks/currency).

Documentation: [tiny-blocks.github.io/money](https://tiny-blocks.github.io/money/)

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
use TinyBlocks\Math\BigDecimal;
use TinyBlocks\Math\BigDecimals;
use TinyBlocks\Math\BigRational;
use TinyBlocks\Math\Percentage;
use TinyBlocks\Math\RoundingMode;
use TinyBlocks\Money\CurrencyConverter;
use TinyBlocks\Money\ExchangeRate;
use TinyBlocks\Money\InMemoryExchangeRateProvider;
use TinyBlocks\Money\Money;
use TinyBlocks\Money\Monies;
use TinyBlocks\Money\PositiveMoney;

$price = Money::of(amount: '149.90', currency: Currency::BRL);
$discount = $price->portion(rounding: RoundingMode::HalfUp, percentage: Percentage::of(value: '15%'));
$total = $price->minus(subtrahend: $discount);

$discount->toString(); # BRL 22.49
$total->toString();    # BRL 127.41

$installments = $total->split(parts: 2);

$installments->first()->toString();                                       # BRL 63.71
$installments->last()->toString();                                        # BRL 63.70
$installments->total(currency: Currency::BRL)->equals(other: $total);     # true
```

The short examples below use the same imports and variables.

The exceptions of the library are in `TinyBlocks\Money\Exceptions`. All of them implement `MoneyFailure`, so one `catch`
handles them. Those that come from `tiny-blocks/math` implement `MathFailure`.

### Creating

#### of

Reads the text of an amount, in the unit of the currency. Missing fraction digits are filled with zeros.

```php
Money::of(amount: '19.9', currency: Currency::BRL)->toString(); # BRL 19.90
Money::of(amount: '500', currency: Currency::JPY)->toString();  # JPY 500
```

Raises `TinyBlocks\Money\Exceptions\InvalidAmount` when the text is not a number, or has more fraction digits than the
currency, such as `19.901` in `BRL`.

#### fromMinorUnits

Reads an integer in the smallest unit of the currency, the form that payment APIs and database columns use.

```php
Money::fromMinorUnits(amount: 1990, currency: Currency::BRL)->toString(); # BRL 19.90
Money::fromMinorUnits(amount: 1990, currency: Currency::JPY)->toString(); # JPY 1990
```

#### fromDecimal

Rounds the result of a calculation of `tiny-blocks/math` to the fraction digits of the currency.

```php
$decimal = BigDecimal::of(value: '10.125');
Money::fromDecimal(amount: $decimal, currency: Currency::BRL, rounding: RoundingMode::HalfUp)->toString(); # BRL 10.13
```

#### zero

```php
Money::zero(currency: Currency::BRL)->toString(); # BRL 0.00
```

### Calculating

Every method returns a new `Money`. The amount may be negative, as in a refund or a debt. When it must not be, see
[Refusing a sign](#refusing-a-sign).

An amount is an integer of 64 bits in the smallest unit of the currency, so in `BRL` it goes up to 92 quadrillion. A
calculation that leaves this range raises `TinyBlocks\Money\Exceptions\AmountOutOfRange`.

#### plus and minus

Exact. Both raise `TinyBlocks\Money\Exceptions\CurrencyMismatch` when the currencies differ.

```php
$price->plus(addend: Money::of(amount: '0.10', currency: Currency::BRL))->toString();      # BRL 150.00
$price->minus(subtrahend: Money::of(amount: '150', currency: Currency::BRL))->toString();  # BRL -0.10
```

#### times

Multiplies by a quantity, exactly.

```php
$price->times(quantity: 3)->toString(); # BRL 449.70
```

#### multipliedBy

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

#### dividedBy

Divides by any number of `tiny-blocks/math` and rounds once, for a unit price or an average. The rounded parts may not
add up to the amount, so use [split](#split) for installments.

```php
$price->dividedBy(divisor: BigDecimal::of(value: 12), rounding: RoundingMode::HalfUp)->toString(); # BRL 12.49
```

#### portion

Returns the part that a percentage represents. To get what is left, subtract the part from the amount, as the main
example does, so both always add up to it.

```php
$price->portion(rounding: RoundingMode::Down, percentage: Percentage::of(value: '15%'))->toString(); # BRL 22.48
```

#### negated and absolute

```php
$price->negated()->toString();             # BRL -149.90
$price->negated()->absolute()->toString(); # BRL 149.90
```

### Dividing

The parts always add up to the amount. No cent is lost or created.

#### split

Divides into equal parts. They differ by one minor unit at most, and the larger ones come first.

```php
Money::of(amount: '100', currency: Currency::BRL)->split(parts: 3)->first()->toString(); # BRL 33.34
```

Raises `TinyBlocks\Math\Exceptions\PartsOutOfRange` when there is less than one part.

#### allocate

Divides in proportion to weights, in the same order. The cents left over go to the parts that lost the largest fraction.

```php
$shares = Money::of(amount: '0.05', currency: Currency::BRL)->allocate(weights: BigDecimals::of(3, 7));
$shares->first()->toString(); # BRL 0.02
$shares->last()->toString();  # BRL 0.03
```

Raises `NegativeWeight` for a negative weight, and `DivisionByZero` when the weights sum to zero. Both are in
`TinyBlocks\Math\Exceptions`.

#### Monies

The collection that `split` and `allocate` return. Create your own from the lines of an order, for example. It has every
method of [tiny-blocks/collection](https://github.com/tiny-blocks/collection), and `total`.

```php
$lines = Monies::createFrom(elements: [$price, $discount]);
$lines->total(currency: Currency::BRL)->toString(); # BRL 172.39
$lines->lowest()->toString();                       # BRL 22.49
```

`total` receives the currency because a collection without amounts has none, and its total is zero. It raises
`CurrencyMismatch` when an amount has another currency.

### Refusing a sign

#### PositiveMoney and NonNegativeMoney

Types that make the rule part of the signature. A method that receives a `PositiveMoney` never gets zero or a debt.

| Type               | Accepts      | For example                        | Raises              |
|--------------------|--------------|------------------------------------|---------------------|
| `Money`            | Every sign   | A balance, a refund, a difference. |                     |
| `PositiveMoney`    | Above zero   | A charge, a payment.               | `NonPositiveAmount` |
| `NonNegativeMoney` | Zero or more | A price that may be free.          | `NegativeAmount`    |

Both are created with `of`, `fromMinorUnits`, or `from`, and `plus` keeps the type. The other calculations can change
the sign, so they belong to `Money`. Go there with `toMoney`, and come back with `from`, which checks the rule again.

```php
$charge = PositiveMoney::of(amount: '49.90', currency: Currency::BRL);
$total = PositiveMoney::from(amount: $charge->toMoney()->times(quantity: 3));

$total->toString(); # BRL 149.70
```

#### Monetary

The interface of the three types. The calculations and the comparisons take any of them.

```php
$price->minus(subtrahend: $charge)->toString(); # BRL 100.00
$charge->isLessThan(other: $price);             # true
```

Two instances of different types are never `equals`, even with the same amount. Compare them with `compareTo`.

### Changing the currency

#### ExchangeRate

How much one unit of the base currency is worth in the quote currency, in the order that the market writes the pair.
`convertedAt` works in both directions, and rounds once to the fraction digits of the other currency.

```php
$rate = ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL);
$rate->toString(); # USD/BRL 5.40

$dollars = Money::of(amount: '10.00', currency: Currency::USD);
$dollars->convertedAt(rate: $rate, rounding: RoundingMode::HalfUp)->toString(); # BRL 54.00
$price->convertedAt(rate: $rate, rounding: RoundingMode::HalfUp)->toString();   # USD 27.76
```

Raises `CurrencyMismatch` when the money has none of the two currencies. `of` raises `InvalidExchangeRate` when the rate
is not above zero.

#### CurrencyConverter

Finds the rate for you. Inject it where you convert, with a source of rates and the pivot, which is the currency that
the source quotes the others against.

```php
$converter = new CurrencyConverter(
    pivot: Currency::BRL,
    rates: InMemoryExchangeRateProvider::from(
        ExchangeRate::of(base: Currency::USD, rate: '5.40', quote: Currency::BRL),
        ExchangeRate::of(base: Currency::EUR, rate: '6.30', quote: Currency::BRL)
    )
);

$converter->convert(money: $dollars, target: Currency::EUR, rounding: RoundingMode::HalfUp)->toString(); # EUR 8.57
```

It uses the pair in either direction, and otherwise goes through the pivot, as from `USD` to `EUR` above. The result is
rounded only at the end. Raises `ExchangeRateNotFound` when no rate leads to the currency.

A bank buys and sells at different rates. To charge that difference, give each direction its own `ExchangeRate`, because
the one in the direction of the conversion comes first.

#### Your source of rates

Implement `ExchangeRateProvider` to read an API or a table. It has one method, and returns `null` for a pair that it
does not have.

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

When the source gives every rate at once, as a central bank does, load them into `InMemoryExchangeRateProvider`. It also
serves the tests.

### Comparing

#### equals and hashCode

Two instances are equal when the amount and the currency are the same. Equal instances have the same hash.

```php
$price->equals(other: Money::fromMinorUnits(amount: 14990, currency: Currency::BRL)); # true
```

#### compareTo and the order

`compareTo` returns a negative number, zero, or a positive number, ready for `usort`. All of these raise
`CurrencyMismatch` when the currencies differ.

| Method                   | True when                               |
|--------------------------|-----------------------------------------|
| `isLessThan`             | This amount is below the other one.     |
| `isGreaterThan`          | This amount is above the other one.     |
| `isLessThanOrEqualTo`    | This amount is not above the other one. |
| `isGreaterThanOrEqualTo` | This amount is not below the other one. |

```php
$discount->isLessThan(other: $price); # true
```

Do not use `==`, `<`, or `>` on these objects, because PHP compares their internal state.

#### Sign and currency

| Method              | True when                              |
|---------------------|----------------------------------------|
| `isZero`            | The amount is zero.                    |
| `isNegative`        | The amount is below zero.              |
| `isPositive`        | The amount is above zero.              |
| `hasSameCurrencyAs` | The other money has the same currency. |

### Reading and writing

#### amount, currency, and toMinorUnits

```php
$price->amount()->toString(); # 149.90
$price->currency();           # Currency::BRL
$price->toMinorUnits();       # 14990
```

#### toString

The currency code and the amount, for logs and messages. It does not follow the format of a country.

```php
$price->toString(); # BRL 149.90
```

To show it to a person, take the fraction digits from the currency. Do not divide by 100, because the yen has no cents
and the Kuwaiti dinar has three digits.

```php
$balance = Money::of(amount: '1234.56', currency: Currency::BRL);

number_format(
    num: $balance->amount()->toFloat(),
    decimals: $balance->currency()->fractionDigits(),
    decimal_separator: ',',
    thousands_separator: '.'
); # 1.234,56
```

#### toJson

Gives the text that `json_encode` and [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) write. The amount is
text, because a JSON number can lose digits.

```php
$price->toJson(); # {"amount":"149.90","currency":"BRL"}
```

#### Reading back

The mapper reads the same form, alone or inside another object, and applies the rules of [of](#of).

```php
<?php

declare(strict_types=1);

use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Money\Money;

$source = '{"amount":"149.90","currency":"BRL"}';

Mapper::create()->toObject(type: Money::class, source: $source)->toString(); # BRL 149.90
```

## FAQ

### 01. Which rounding should I use?

The one that your contract or your law names. `HalfUp` is the usual one for prices. `HalfEven` avoids a drift upward
when many rounded values are added.

### 02. Where do the rates come from?

From you. They change, and need a source that you trust, so the library has none. See
[Your source of rates](#your-source-of-rates).

## License

**Money** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
