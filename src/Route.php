<?php

declare(strict_types=1);

namespace Krag\Sroute;

class Route
{
    public ?string $name = null;

    /** @var list<string> */
    public array $guards = [];

    public bool $checksToken = true;

    /** @var list<string> */
    public array $oldAddresses = [];

    private string $pattern;

    /** @var array<string, string> */
    private array $params = [];

    /** @param mixed $handler a page file name, a function, [Class::class, 'method'] or 'Class@method' */
    public function __construct(public readonly string $method, public readonly string $path, public readonly mixed $handler)
    {
        $pattern = '';
        foreach (preg_split('/(\{[^}]*\})/', $path, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $part) {
            if ($part === '' || $part[0] !== '{') {
                $pattern .= preg_quote($part, '~');

                continue;
            }
            if (! preg_match('/^\{([a-zA-Z_]\w*)(?::(int|slug|any))?\}$/', $part, $m) || isset($this->params[$m[1]])) {
                throw new SrouteException("The address \"$path\" has a part Sroute can't read: $part. Use {name}, {name:int}, {name:slug} or {name:any}, each name once.");
            }
            $kind = $m[2] ?? '';
            $this->params[$m[1]] = $kind;
            $pattern .= '('.['' => '[^/]+', 'int' => '\d{1,18}', 'slug' => '[a-z0-9]+(?:-[a-z0-9]+)*', 'any' => '.+'][$kind].')';
        }
        $this->pattern = '~^'.$pattern.'$~D';
    }

    /** Lets you write url('product', ['id' => 5]) instead of the address. */
    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /** Checks that must pass before the page opens, in this order. */
    public function guard(string ...$names): static
    {
        array_push($this->guards, ...array_values($names));

        return $this;
    }

    /** The old file this page took over, such as '/product.php'. Visitors and Google are sent to the new address. */
    public function replaces(string ...$old): static
    {
        foreach ($old as $address) {
            $this->oldAddresses[] = '/'.ltrim($address, '/');
        }

        return $this;
    }

    /** Only for addresses called by other servers, such as a payment service, that check requests in their own way. */
    public function withoutToken(): static
    {
        $this->checksToken = false;

        return $this;
    }

    /** @return array<string, string>|null the values in the address, or null when it doesn't match */
    public function match(string $path): ?array
    {
        if (! preg_match($this->pattern, $path, $m)) {
            return null;
        }
        array_shift($m);

        return array_combine(array_keys($this->params), array_map('rawurldecode', $m));
    }

    /** @param array<string, scalar> $values */
    public function address(array $values = []): string
    {
        $path = preg_replace_callback('/\{(\w+)(?::(\w+))?\}/', function (array $m) use (&$values) {
            if (! isset($values[$m[1]]) || (string) $values[$m[1]] === '') {
                throw new SrouteException("The address \"{$this->path}\" needs a value for \"{$m[1]}\".");
            }
            $value = (string) $values[$m[1]];
            unset($values[$m[1]]);

            return ($m[2] ?? '') === 'any' ? implode('/', array_map('rawurlencode', explode('/', $value))) : rawurlencode($value);
        }, $this->path);

        return $path.($values ? '?'.http_build_query($values) : '');
    }

    /** @return list<string> */
    public function params(): array
    {
        return array_keys($this->params);
    }
}
