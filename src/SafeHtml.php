<?php

declare(strict_types=1);

namespace Krag\Sroute;

/** HTML that is already safe to show as it is. */
final class SafeHtml implements \Stringable
{
    public function __construct(public readonly string $html) {}

    public function __toString(): string
    {
        return $this->html;
    }
}
