<?php

namespace Krag\Sroute;

class Route
{
    public string $method;
    public string $uri;
    /**
     * @var callable|string
     */
    public $callback;
    public ?string $classMethod;
    public array $middleware = [];
    public ?string $name = null;

    public function __construct(string $method, string $uri, $callback, ?string $classMethod = null)
    {
        $this->method = $method;
        $this->uri = $uri;
        $this->callback = $callback;
        $this->classMethod = $classMethod;
    }

    public function name(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function middleware(array $middleware): self
    {
        $this->middleware = array_merge($this->middleware, $middleware);
        return $this;
    }
}
