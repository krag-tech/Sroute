<?php

declare(strict_types=1);

namespace Krag\Sroute;

/** What a page sends back. */
class Response
{
    /** @param array<string, string> $headers */
    public function __construct(public string $body = '', public int $status = 200, public array $headers = [])
    {
        $this->headers += ['Content-Type' => 'text/html; charset=utf-8'];
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP), $status, ['Content-Type' => 'application/json; charset=utf-8', 'Vary' => 'Accept']);
    }

    /** Only goes to addresses on this site, unless you say otherwise. */
    public static function redirect(string $to, int $status = 303, bool $elsewhere = false): self
    {
        if (! $elsewhere && ! self::isLocal($to)) {
            throw new SrouteException("redirect() stays on this site, and \"$to\" is somewhere else. Use redirect(\$address, elsewhere: true) if you mean it.");
        }
        if (preg_match('/[\r\n]/', $to)) {
            throw new SrouteException('An address can\'t contain a line break.');
        }

        return new self('', $status, ['Location' => $to]);
    }

    public static function isLocal(string $address): bool
    {
        // Browsers read "//host" and "/\host" as another site, and drop tabs and line breaks.
        return (bool) preg_match('~^/(?![/\\\\])[^\x00-\x1f\\\\]*$~', $address);
    }

    public function header(string $name, string $value): static
    {
        $this->headers[$name] = $value;

        return $this;
    }

    public function send(bool $withBody = true): void
    {
        if (! headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name.': '.str_replace(["\r", "\n"], '', $value));
            }
        }
        if ($withBody) {
            echo $this->body;
        }
    }
}
