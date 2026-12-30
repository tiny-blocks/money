<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Money\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Money\Models\Invoice;
use TinyBlocks\Currency\Currency;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Money\Exceptions\CurrencyMismatch;
use TinyBlocks\Money\Exceptions\InvalidAmount;
use TinyBlocks\Money\Money;
use TinyBlocks\Money\Monies;

final class MoniesTest extends TestCase
{
    private const string INVOICE = '{"total":{"amount":"10.00","currency":"BRL"},'
        . '"installments":[{"amount":"5.00","currency":"BRL"},{"amount":"5.00","currency":"BRL"}]}';

    public function testTotalWhenThereAreNoMoniesThenZero(): void
    {
        /** @Given no amounts */
        $monies = Monies::createFromEmpty();

        /** @When asking for the total */
        $total = $monies->total(currency: Currency::BRL);

        /** @Then it is zero in the given currency */
        self::assertSame('BRL 0.00', $total->toString());
    }

    public function testToObjectWhenMapperReadsAnInvoiceThenItWritesTheSameText(): void
    {
        /** @Given a mapper without any configuration */
        $mapper = Mapper::create();

        /** @When the mapper reads an invoice */
        $invoice = $mapper->toObject(type: Invoice::class, source: self::INVOICE);

        /** @Then the installments sum to the total */
        self::assertTrue($invoice->total->equals(other: $invoice->installments->total(currency: Currency::BRL)));

        /** @And the mapper writes the same text */
        self::assertSame(self::INVOICE, $mapper->toJson(source: $invoice));

        /** @And json_encode does too */
        self::assertSame(self::INVOICE, json_encode($invoice));
    }

    public function testTotalWhenAnAmountHasAnotherCurrencyThenCurrencyMismatch(): void
    {
        /** @Given amounts in two currencies */
        $monies = Monies::createFrom(elements: [
            Money::of(amount: '1.00', currency: Currency::BRL),
            Money::of(amount: '1.00', currency: Currency::USD)
        ]);

        /** @Then an exception indicating the mismatch is thrown */
        $this->expectException(CurrencyMismatch::class);

        /** @When asking for the total */
        $monies->total(currency: Currency::BRL);
    }

    public function testToObjectWhenMapperReadsAnAmountTheCurrencyRefusesThenInvalidAmount(): void
    {
        /** @Given a source with more fraction digits than the currency */
        $source = '{"amount":"19.901","currency":"BRL"}';

        /** @Then an exception indicating the invalid amount is thrown */
        $this->expectException(InvalidAmount::class);

        /** @When the mapper reads the money */
        Mapper::create()->toObject(type: Money::class, source: $source);
    }
}
