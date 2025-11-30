<?php

namespace Krag\Sroute;

use Closure;
use Krag\Sroute\Exception\RouteNotFoundException;
use Krag\Sroute\Exception\MethodNotAllowedException;

class Router
{
    /**
     * @var Route[]
     */
    private array $routes = [];
    private array $namedRoutes = [];
    private string $basePath = '';
    private array $middlewareAliases = [];

    public function __construct()
    {
        $this->detectBasePath();
    }

    private function detectBasePath()
    {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = str_ends_with($scriptName, '/index.php')
            ? dirname($scriptName)
            : rtrim($scriptName, '/');
        
        if ($base === '\\' || $base === '/') {
            $base = '';
        }
        $this->basePath = $base;
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    public function get(string $uri, $callback, ?string $classMethod = null): Route
    {
        return $this->addRoute('GET', $uri, $callback, $classMethod);
    }

    public function post(string $uri, $callback, ?string $classMethod = null): Route
    {
        return $this->addRoute('POST', $uri, $callback, $classMethod);
    }
    
    public function put(string $uri, $callback, ?string $classMethod = null): Route
    {
        return $this->addRoute('PUT', $uri, $callback, $classMethod);
    }

    public function patch(string $uri, $callback, ?string $classMethod = null): Route
    {
        return $this->addRoute('PATCH', $uri, $callback, $classMethod);
    }

    public function delete(string $uri, $callback, ?string $classMethod = null): Route
    {
        return $this->addRoute('DELETE', $uri, $callback, $classMethod);
    }

    public function addRoute(string $method, string $uri, $callback, ?string $classMethod = null): Route
    {
        if ($uri === '' || $uri[0] !== '/') {
            $uri = '/' . $uri;
        }
        
        $route = new Route($method, $uri, $callback, $classMethod);
        $this->routes[] = $route;
        return $route;
    }

    public function aliasMiddleware(string $alias, string $class): self
    {
        $this->middlewareAliases[$alias] = $class;
        return $this;
    }

    /**
     * Alias for dispatch() to maintain backward compatibility or user preference.
     */
    public function load()
    {
        $this->dispatch();
    }

    public function dispatch()
    {
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $requestUri = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
        $basePath = $this->getBasePath();

        $matchedRoute = null;
        $uriMatchedButMethodMismatch = false;

        foreach ($this->routes as $route) {
            // Register named routes for lookup
            if ($route->name) {
                $this->namedRoutes[$route->name] = $route;
            }

            $pattern = $this->uriPattern($basePath . $route->uri);

            if (preg_match($pattern, $requestUri, $matches)) {
                array_shift($matches); // Remove full match

                if ($route->method === $requestMethod) {
                    $this->handleRoute($route, $matches);
                    return;
                } else {
                    $uriMatchedButMethodMismatch = true;
                }
            }
        }

        if ($uriMatchedButMethodMismatch) {
            throw new MethodNotAllowedException("Method Not Allowed");
        } else {
            throw new RouteNotFoundException("Route Not Found");
        }
    }

    private function handleRoute(Route $route, array $params)
    {
        // Controller Handling
        $callback = $route->callback;
        
        $finalCallable = function () use ($callback, $route, $params) {
            if (is_callable($callback)) {
                call_user_func($callback, ...$params);
            } else {
                // Handle "Controller@method" string format if passed as single string
                if (is_string($callback) && strpos($callback, '@') !== false) {
                    [$controllerClass, $method] = explode('@', $callback);
                } else {
                    $controllerClass = $callback;
                    $method = $route->classMethod;
                }

                if (class_exists($controllerClass)) {
                    $controller = new $controllerClass();
                    if (method_exists($controller, $method)) {
                        $controller->{$method}(...array_values($params));
                    } else {
                        throw new \Exception("Method '$method' not found in controller '$controllerClass'");
                    }
                } else {
                     throw new \Exception("Controller '$controllerClass' not found.");
                }
            }
        };

        // Middleware Pipeline
        $pipeline = array_reduce(
            array_reverse($route->middleware),
            function ($next, $middlewareAlias) {
                $middlewareClass = $this->middlewareAliases[$middlewareAlias] ?? null;
                // If not found in aliases, maybe it's a class name?
                if (!$middlewareClass && class_exists($middlewareAlias)) {
                    $middlewareClass = $middlewareAlias;
                }

                if ($middlewareClass && class_exists($middlewareClass)) {
                    $middlewareInstance = new $middlewareClass();
                    if (method_exists($middlewareInstance, 'handle')) {
                        return function () use ($middlewareInstance, $next) {
                            return $middlewareInstance->handle($next);
                        };
                    }
                }
                // If middleware not found or invalid, just return next (or throw exception)
                // For now, we proceed.
                return $next;
            },
            $finalCallable
        );

        $pipeline();
    }

    private function uriPattern(string $uri): string
    {
        return "#^" . preg_replace('/\{([^\/]+)\}/', '([^/]+)', $uri) . "$#";
    }

    public function route(string $name, array $params = []): string
    {
        // Populate namedRoutes if not already (in case dispatch wasn't called)
        if (empty($this->namedRoutes)) {
             foreach ($this->routes as $r) {
                if ($r->name) {
                    $this->namedRoutes[$r->name] = $r;
                }
             }
        }

        if (!isset($this->namedRoutes[$name])) {
            throw new \Exception("Route name '$name' not found.");
        }

        $uri = $this->namedRoutes[$name]->uri;

        foreach ($params as $key => $value) {
            $uri = str_replace("{" . $key . "}", $value, $uri);
        }

        return $this->currentDomain() . $this->getBasePath() . $uri;
    }

    private function currentDomain(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
}
