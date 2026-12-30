<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Exceptions;

use Throwable;

/**
 * Contract implemented by every exception of this library, so one <code>catch</code> handles all of them.
 *
 * <p>The exceptions of <code>tiny-blocks/math</code>, such as the one for a division by zero, implement
 * <code>MathFailure</code> instead.</p>
 */
interface MoneyFailure extends Throwable
{
}
