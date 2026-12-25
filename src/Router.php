<?php

declare(strict_types=1);

namespace Krag\Sroute;

/** Matches an address to a route. It can be used by itself, without the rest of Sroute. */
class Router
{
    /** @var list<Route> */
    private array $routes = [];

    public function get(string $path, mixed $handler): Route
    {
        return $this->add('GET', $path, $handler);
    }

    public function post(string $path, mixed $handler): Route
    {
        return $this->add('POST', $path, $handler);
    }

    public function put(string $path, mixed $handler): Route
    {
        return $this->add('PUT', $path, $handler);
    }

    public function patch(string $path, mixed $handler): Route
    {
        return $this->add('PATCH', $path, $handler);
    }

    public function delete(string $path, mixed $handler): Route
    {
        return $this->add('DELETE', $path, $handler);
    }

    public function add(string $method, string $path, mixed $handler): Route
    {
        return $this->routes[] = new Route(strtoupper($method), self::clean($path), $handler);
    }

    /** @return list<Route> */
    public function all(): array
    {
        return $this->routes;
    }

    /**
     * @return array{Route, array<string, string>}
     *
     * @throws HttpException 404 when nothing matches, 405 when only the method is wrong
     */
    public function match(string $method, string $path): array
    {
        $method = strtoupper($method);
        $path = self::clean($path);
        $allowed = [];
        foreach ($this->routes as $route) {
            $values = $route->match($path);
            if ($values === null) {
                continue;
            }
            if ($route->method === $method || ($method === 'HEAD' && $route->method === 'GET')) {
                return [$route, $values];
            }
            $allowed[$route->method] = true;
        }
        if ($allowed) {
            if (isset($allowed['GET'])) {
                $allowed['HEAD'] = true;
            }
            throw new HttpException(405, 'This address does not accept that kind of request.', ['Allow' => implode(', ', array_keys($allowed))]);
        }
        throw new HttpException(404, 'Page not found.');
    }

    public function named(string $name): Route
    {
        foreach ($this->routes as $route) {
            if ($route->name === $name) {
                return $route;
            }
        }
        throw new SrouteException("There is no route named \"$name\".");
    }

    private static function clean(string $path): string
    {
        return '/'.trim($path, '/');
    }
}
