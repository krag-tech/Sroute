<?php

declare(strict_types=1);

namespace Krag\Sroute;

/** A view with its data. The same page can also answer with the data alone. */
class Page
{
    /** @var list<string>|null */
    public ?array $shared = null;

    public int $status = 200;

    /** @param array<string, mixed> $data */
    public function __construct(public readonly string $view, public readonly array $data = []) {}

    /**
     * Lets apps ask for this page's data as JSON, by sending "Accept: application/json".
     * Only the names listed here are sent, so nothing private leaks by accident.
     */
    public function share(string ...$names): static
    {
        foreach ($names as $name) {
            if (! array_key_exists($name, $this->data)) {
                throw new SrouteException("share('$name') was asked for, but the page has no \"$name\".");
            }
        }
        $this->shared = array_values($names);

        return $this;
    }

    public function status(int $status): static
    {
        $this->status = $status;

        return $this;
    }
}
