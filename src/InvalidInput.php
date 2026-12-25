<?php

declare(strict_types=1);

namespace Krag\Sroute;

/** Thrown by validate(). Sroute sends the visitor back to the form with these messages. */
class InvalidInput extends \RuntimeException
{
    /** @param array<string, string> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Some fields need another look.');
    }
}
