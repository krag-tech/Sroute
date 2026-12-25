<?php

declare(strict_types=1);

// These live in a namespace on purpose. An old site may already have its own page() or db().
// Use them with: use function Krag\Sroute\{page, db};

namespace Krag\Sroute;

/** Shows site/views/$view.html with this data.
 * @param array<string, mixed> $data */
function page(string $view, array $data = []): Page
{
    return new Page($view, $data);
}

/** Sends data to an app. */
function json(mixed $data, int $status = 200): Response
{
    return Response::json($data, $status);
}

function redirect(string $to, bool $elsewhere = false): Response
{
    // "/cart" means /cart on this site, even when the site is in a folder.
    return Response::redirect($elsewhere ? $to : withBase($to), 303, $elsewhere);
}

/** @internal */
function withBase(string $to): string
{
    $base = Site::current()->request->base;

    return $base !== '' && Response::isLocal($to) && $to !== $base && ! str_starts_with($to, $base.'/') ? $base.$to : $to;
}

function db(): Db
{
    return Site::current()->db();
}

/** Something the visitor sent, from a form or after the ? in the address. */
function input(string $name, mixed $default = null): mixed
{
    return Site::current()->request->input($name, $default);
}

/** True when a form was sent to this page. */
function sent(): bool
{
    return ! in_array(Site::current()->request->method, ['GET', 'HEAD'], true);
}

/** Checks what was sent, and goes back to the form with messages if something is wrong.
 * @param array<string, string> $rules
 * @return array<string, mixed> */
function validate(array $rules): array
{
    return Validator::check(Site::current()->request->body, $rules);
}

/** The address of a named route.
 * @param array<string, scalar> $values */
function url(string $name, array $values = []): string
{
    return Site::current()->url($name, $values);
}

/** A message for the next page, shown there with {{ notice }}. */
function notice(string $message): void
{
    Session::flash('notice', $message);
}

/** Ends the page with an error, such as stop(404). */
function stop(int $status, string $message = ''): never
{
    throw new HttpException($status, $message !== '' ? $message : ($status === 404 ? 'Page not found.' : 'This page can\'t be shown.'));
}

/** Makes text safe to print. Only needed in .php files: templates do it for you. */
function text(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
