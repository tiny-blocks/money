<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Money\Models;

use TinyBlocks\Money\Money;
use TinyBlocks\Money\Monies;

final readonly class Invoice
{
    public function __construct(public Money $total, public Monies $installments)
    {
    }
}
