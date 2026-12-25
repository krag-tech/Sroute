<?php

declare(strict_types=1);

namespace Krag\Sroute;

/** Stops a page and answers with an error, such as 404. */
class HttpException extends \RuntimeException
{
    /** @param array<string, string> $headers */
    public function __construct(public readonly int $status, string $message = '', public readonly array $headers = [])
    {
        parent::__construct($message, $status);
    }
}
