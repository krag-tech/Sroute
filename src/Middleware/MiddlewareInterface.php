<?php

namespace Krag\Sroute\Middleware;

use Closure;

interface MiddlewareInterface
{
    public function handle(Closure $next);
}
