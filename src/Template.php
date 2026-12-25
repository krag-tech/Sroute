<?php

declare(strict_types=1);

namespace Krag\Sroute;

/**
 * Small templates that can show data and nothing else: no PHP runs inside them.
 * The syntax is a small part of Twig's, so moving to Twig later is easy.
 */
class Template
{
    /** @var array<string, list<array<string, mixed>>> */
    private array $parsed = [];

    /** @var array<string, callable> */
    private array $filters;

    public function __construct(private readonly string $folder)
    {
        $this->filters = [
            'upper' => fn ($v) => mb_strtoupper((string) $v),
            'lower' => fn ($v) => mb_strtolower((string) $v),
            'number' => fn ($v, $places = 0) => number_format((float) $v, (int) $places),
            'date' => fn ($v, $format = 'j M Y') => ($v instanceof \DateTimeInterface ? $v : new \DateTimeImmutable(is_int($v) ? "@$v" : (string) $v))->format((string) $format),
            'default' => fn ($v, $other = '') => $v === null || $v === '' ? $other : $v,
            'count' => fn ($v) => is_countable($v) ? count($v) : mb_strlen((string) $v),
            'join' => fn ($v, $with = ', ') => implode((string) $with, (array) $v),
        ];
    }

    public function filter(string $name, callable $filter): void
    {
        $this->filters[$name] = $filter;
    }

    public function exists(string $view): bool
    {
        return is_file($this->folder.'/'.$this->safe($view).'.html');
    }

    /** @param array<string, mixed> $data */
    public function render(string $view, array $data = []): string
    {
        return $this->renderFile($view, $data, 0);
    }

    /** @param array<string, mixed> $data */
    private function renderFile(string $view, array $data, int $depth): string
    {
        if ($depth > 30) {
            throw new SrouteException("The view \"$view\" includes itself.");
        }
        $view = $this->safe($view);
        if (! isset($this->parsed[$view])) {
            $file = "$this->folder/$view.html";
            if (! is_file($file)) {
                throw new SrouteException("There is no view at $file.");
            }
            $this->parsed[$view] = $this->parse((string) file_get_contents($file), $view);
        }
        $layout = null;
        $html = $this->run($this->parsed[$view], $data, $depth, $layout);

        // The page's finished HTML goes into the layout as {{ content }}.
        return $layout === null ? $html : $this->renderFile($layout, ['content' => new SafeHtml($html)] + $data, $depth + 1);
    }

    /** @return list<array<string, mixed>> */
    private function parse(string $source, string $view): array
    {
        $parts = preg_split('/(\{\{.*?\}\}|\{%.*?%\}|\{#.*?#\})/s', $source, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $line = 1;
        $root = ['type' => 'root', 'body' => []];
        $stack = [&$root];
        $fail = function (string $why) use (&$line, $view): never {
            throw new SrouteException("$view.html, line $line: $why");
        };
        foreach ($parts as $part) {
            $top = &$stack[count($stack) - 1];
            $list = ($top['inElse'] ?? false) ? 'else' : 'body';
            $open = substr($part, 0, 2);
            if ($open === '{{') {
                $top[$list][] = ['type' => 'show', 'value' => $this->expression(trim(substr($part, 2, -2)), $fail)];
            } elseif ($open === '{%') {
                $tag = trim(substr($part, 2, -2));
                if (preg_match('/^if\s+(.+)$/s', $tag, $m)) {
                    $node = ['type' => 'if', 'test' => $this->expression($m[1], $fail), 'body' => [], 'else' => [], 'line' => $line];
                    $top[$list][] = &$node;
                    $stack[] = &$node;
                    unset($node);
                } elseif (preg_match('/^for\s+([a-zA-Z_]\w*)\s+in\s+(.+)$/s', $tag, $m)) {
                    $node = ['type' => 'for', 'name' => $m[1], 'in' => $this->expression($m[2], $fail), 'body' => [], 'else' => [], 'line' => $line];
                    $top[$list][] = &$node;
                    $stack[] = &$node;
                    unset($node);
                } elseif ($tag === 'else') {
                    if (! in_array($top['type'], ['if', 'for'], true) || isset($top['inElse'])) {
                        $fail('{% else %} has no {% if %} or {% for %} before it.');
                    }
                    $top['inElse'] = true;
                } elseif ($tag === 'endif' || $tag === 'endfor') {
                    if ($top['type'] !== substr($tag, 3)) {
                        $fail("{% $tag %} has nothing to close.");
                    }
                    array_pop($stack);
                } elseif (preg_match('/^(include|layout)\s+([\'"])([\w\/-]+)\2$/', $tag, $m)) {
                    $top[$list][] = ['type' => $m[1], 'view' => $m[3]];
                } elseif ($tag === 'csrf') {
                    $top[$list][] = ['type' => 'csrf'];
                } else {
                    $fail("Sroute doesn't know {% $tag %}.");
                }
            } elseif ($open !== '{#' && $part !== '') {
                $top[$list][] = ['type' => 'text', 'text' => $part];
            }
            $line += substr_count($part, "\n");
            unset($top);
        }
        if (count($stack) > 1) {
            $line = $stack[count($stack) - 1]['line'];
            $fail('{% '.$stack[count($stack) - 1]['type'].' %} is never closed.');
        }

        return $root['body'];
    }

    /**
     * Reads: names (product.name), 'text', numbers, true, false, null, not, and, or, comparisons, ( ) and | filters.
     *
     * @return array<int, mixed>
     */
    private function expression(string $source, callable $fail): array
    {
        preg_match_all('/\s*(?:(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")|(\d+(?:\.\d+)?)|([a-zA-Z_]\w*(?:\.\w+)*)|(==|!=|>=|<=|>|<|\||\(|\)|,|-))/A', $source, $m, PREG_SET_ORDER);
        if (strlen(rtrim($source)) !== array_sum(array_map(fn ($t) => strlen($t[0]), $m)) || ! $m) {
            $fail("Can't read \"$source\".");
        }
        $tokens = array_map(fn ($t) => match (true) {
            ($t[4] ?? '') !== '' => ['op', $t[4]],
            ($t[3] ?? '') !== '' => in_array($t[3], ['and', 'or', 'not'], true) ? ['op', $t[3]] : ['name', $t[3]],
            ($t[2] ?? '') !== '' => ['value', str_contains($t[2], '.') ? (float) $t[2] : (int) $t[2]],
            default => ['value', stripslashes(substr($t[1], 1, -1))],
        }, $m);
        $at = 0;
        $is = function (string ...$ops) use (&$tokens, &$at): bool {
            return isset($tokens[$at]) && $tokens[$at][0] === 'op' && in_array($tokens[$at][1], $ops, true);
        };
        $or = null;
        $atom = function () use (&$tokens, &$at, &$or, $is, $fail, $source): array {
            $token = $tokens[$at++] ?? null;
            if ($token === null) {
                $fail("\"$source\" stops too early.");
            }
            if ($token === ['op', '(']) {
                $inside = $or();
                if (! $is(')')) {
                    $fail("\"$source\" is missing a ).");
                }
                $at++;

                return $inside;
            }
            if ($token === ['op', '-'] && ($tokens[$at][0] ?? '') === 'value' && ! is_string($tokens[$at][1])) {
                return ['value', -$tokens[$at++][1]];
            }
            if ($token[0] === 'op') {
                $fail("\"$source\" has \"{$token[1]}\" in the wrong place.");
            }
            if ($token[0] === 'name') {
                $words = ['true' => true, 'false' => false, 'null' => null];

                return array_key_exists($token[1], $words) ? ['value', $words[$token[1]]] : ['name', explode('.', $token[1])];
            }

            return $token;
        };
        $filtered = function () use (&$tokens, &$at, $atom, $is, $fail): array {
            $value = $atom();
            while ($is('|')) {
                $at++;
                $name = $tokens[$at++] ?? ['', ''];
                if ($name[0] !== 'name' || ($name[1] !== 'raw' && ! isset($this->filters[$name[1]]))) {
                    $fail("There is no filter called \"{$name[1]}\".");
                }
                $arguments = [];
                if ($is('(')) {
                    do {
                        $at++;
                        $arguments[] = $atom();
                    } while ($is(','));
                    if (! $is(')')) {
                        $fail("The filter \"{$name[1]}\" is missing a ).");
                    }
                    $at++;
                }
                $value = ['filter', $name[1], $value, $arguments];
            }

            return $value;
        };
        $compare = function () use (&$tokens, &$at, &$compare, $filtered, $is): array {
            if ($is('not')) {
                $at++;

                return ['not', $compare()];
            }
            $left = $filtered();
            if ($is('==', '!=', '>', '<', '>=', '<=')) {
                $op = $tokens[$at++][1];

                return ['compare', $op, $left, $filtered()];
            }

            return $left;
        };
        $and = function () use (&$at, $compare, $is): array {
            $left = $compare();
            while ($is('and')) {
                $at++;
                $left = ['and', $left, $compare()];
            }

            return $left;
        };
        $or = function () use (&$at, $and, $is): array {
            $left = $and();
            while ($is('or')) {
                $at++;
                $left = ['or', $left, $and()];
            }

            return $left;
        };
        $tree = $or();
        if ($at !== count($tokens)) {
            $fail("Can't read \"$source\".");
        }

        return $tree;
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @param  array<string, mixed>  $data
     */
    private function run(array $nodes, array $data, int $depth, ?string &$layout): string
    {
        $out = '';
        foreach ($nodes as $node) {
            switch ($node['type']) {
                case 'text': $out .= $node['text'];
                    break;
                case 'show': $out .= self::escape($this->value($node['value'], $data));
                    break;
                case 'if': $out .= $this->run(self::truthy($this->value($node['test'], $data)) ? $node['body'] : $node['else'], $data, $depth, $layout);
                    break;
                case 'include': $out .= $this->renderFile($node['view'], $data, $depth + 1);
                    break;
                case 'layout': $layout = $node['view'];
                    break;
                case 'csrf': $out .= '<input type="hidden" name="_token" value="'.htmlspecialchars(Session::token(), ENT_QUOTES).'">';
                    break;
                case 'for':
                    $items = $this->value($node['in'], $data);
                    $items = is_iterable($items) ? $items : [];
                    $count = 0;
                    foreach ($items as $key => $item) {
                        $count++;
                        $out .= $this->run($node['body'], [$node['name'] => $item, 'loop' => ['index' => $count, 'first' => $count === 1, 'key' => $key]] + $data, $depth, $layout);
                    }
                    if ($count === 0) {
                        $out .= $this->run($node['else'], $data, $depth, $layout);
                    }
            }
        }

        return $out;
    }

    /**
     * @param  array<int, mixed>  $tree
     * @param  array<string, mixed>  $data
     */
    private function value(array $tree, array $data): mixed
    {
        switch ($tree[0]) {
            case 'value': return $tree[1];
            case 'not': return ! self::truthy($this->value($tree[1], $data));
            case 'and': return self::truthy($this->value($tree[1], $data)) && self::truthy($this->value($tree[2], $data));
            case 'or': return self::truthy($this->value($tree[1], $data)) || self::truthy($this->value($tree[2], $data));
            case 'compare':
                [$a, $b] = [$this->value($tree[2], $data), $this->value($tree[3], $data)];

                return match ($tree[1]) {
                    '==' => $a == $b, '!=' => $a != $b, '>' => $a > $b, '<' => $a < $b, '>=' => $a >= $b, '<=' => $a <= $b,
                };
            case 'filter':
                $value = $this->value($tree[2], $data);

                return $tree[1] === 'raw' ? new SafeHtml((string) $value) : ($this->filters[$tree[1]])($value, ...array_map(fn ($a) => $this->value($a, $data), $tree[3]));
        }
        $value = $data;
        foreach ($tree[1] as $step) {
            if (is_array($value) || $value instanceof \ArrayAccess) {
                $value = $value[$step] ?? null;
            } elseif (is_object($value)) {
                // Public values only. Templates can't call methods.
                $value = get_object_vars($value)[$step] ?? null;
            } else {
                return null;
            }
        }

        return $value;
    }

    private static function truthy(mixed $value): bool
    {
        return $value instanceof \Countable ? count($value) > 0 : (bool) $value;
    }

    private static function escape(mixed $value): string
    {
        if ($value instanceof SafeHtml) {
            return $value->html;
        }
        if (is_array($value) || (is_object($value) && ! $value instanceof \Stringable)) {
            throw new SrouteException('A template tried to show a list or object. Show one of its values, or use {% for %}.');
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function safe(string $view): string
    {
        if (! preg_match('~^[\w-]+(?:/[\w-]+)*$~D', $view)) {
            throw new SrouteException("\"$view\" is not a view name. Use letters, numbers, - and /, without .html.");
        }

        return $view;
    }
}
