<?php

declare(strict_types=1);

namespace Krag\Sroute;

/** Uses PHP's normal session, so a login made by an old page works on a new one. */
class Session
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_NONE || (PHP_SAPI === 'cli' && isset($_SESSION))) {
            return;
        }
        if (headers_sent($file, $line)) {
            throw new SrouteException("The session can't start because $file already sent output on line $line.");
        }
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'use_strict_mode' => true,
        ]);
    }

    public static function token(): string
    {
        self::start();

        return $_SESSION['_sroute_token'] ??= bin2hex(random_bytes(32));
    }

    public static function tokenMatches(mixed $given): bool
    {
        self::start();

        return is_string($given) && is_string($_SESSION['_sroute_token'] ?? null) && hash_equals($_SESSION['_sroute_token'], $given);
    }

    /** Keeps something for the next page only. */
    public static function flash(string $key, mixed $value): void
    {
        self::start();
        $_SESSION['_sroute_flash'][$key] = $value;
    }

    /** @return array<string, mixed> */
    public static function takeFlash(): array
    {
        // Don't create a session just to find it empty.
        if (session_status() === PHP_SESSION_NONE && ! isset($_COOKIE[session_name()]) && ! isset($_SESSION)) {
            return [];
        }
        self::start();
        $flash = $_SESSION['_sroute_flash'] ?? [];
        unset($_SESSION['_sroute_flash']);

        return is_array($flash) ? $flash : [];
    }
}
