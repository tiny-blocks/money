<?php

declare(strict_types=1);

namespace TinyBlocks\Money\Internal;

trait JsonBehavior
{
    public function jsonSerialize(): mixed
    {
        return json_decode($this->toJson(), true);
    }
}
