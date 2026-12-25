<?php

declare(strict_types=1);

namespace Krag\Sroute;

class Request
{
    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers  lower-case names
     */
    public function __construct(public readonly string $method = 'GET', public readonly string $path = '/', public readonly array $query = [], public readonly array $body = [], public readonly array $headers = [], public readonly string $base = '') {}

    public static function fromPhp(): self
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_') && is_string($value)) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = $value;
            }
        }
        $headers['content-type'] = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        $body = $_POST;
        if (self::saysJson($headers['content-type'])) {
            $body = json_decode((string) file_get_contents('php://input'), true);
            if (! is_array($body)) {
                throw new HttpException(400, 'The request is not valid JSON.');
            }
        }
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        // Browsers can only send GET and POST from a form.
        if ($method === 'POST' && in_array($wanted = strtoupper(is_string($body['_method'] ?? null) ? $body['_method'] : ''), ['PUT', 'PATCH', 'DELETE'], true)) {
            $method = $wanted;
        }
        // The folder sroute.php is in. PHP's own test server reports the visited address here instead.
        $script = PHP_SAPI === 'cli-server' ? '/' : (string) ($_SERVER['SCRIPT_NAME'] ?? '/');
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/.');
        $path = explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0];
        if ($base !== '' && ($path === $base || str_starts_with($path, $base.'/'))) {
            $path = substr($path, strlen($base));
        } elseif (str_ends_with($base, '/public')) {
            // A .htaccess one folder up sends visitors into /public without showing it.
            $base = substr($base, 0, -7);
            $path = str_starts_with($path, $base.'/') ? substr($path, strlen($base)) : $path;
        }

        return new self($method, $path === '' ? '/' : $path, $_GET, $body, $headers, $base);
    }

    public function input(string $name, mixed $default = null): mixed
    {
        return $this->body[$name] ?? $this->query[$name] ?? $default;
    }

    public function header(string $name): string
    {
        return $this->headers[strtolower($name)] ?? '';
    }

    public function isJson(): bool
    {
        return self::saysJson($this->header('content-type'));
    }

    public function wantsJson(): bool
    {
        $accept = $this->header('accept');

        return str_contains($accept, 'application/json') && ! str_contains($accept, 'text/html');
    }

    private static function saysJson(string $type): bool
    {
        return strtolower(trim(explode(';', $type)[0])) === 'application/json';
    }
}
