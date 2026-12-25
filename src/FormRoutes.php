<?php

declare(strict_types=1);

namespace Krag\Sroute;

/** The two routes of a form, set up together. */
class FormRoutes
{
    public function __construct(private readonly Route $show, private readonly Route $send) {}

    public function name(string $name): static
    {
        $this->show->name($name);

        return $this;
    }

    public function guard(string ...$names): static
    {
        $this->show->guard(...$names);
        $this->send->guard(...$names);

        return $this;
    }

    public function replaces(string ...$old): static
    {
        $this->show->replaces(...$old);

        return $this;
    }
}
