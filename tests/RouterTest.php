<?php

declare(strict_types=1);

namespace Krag\Sroute\Tests;

use Krag\Sroute\HttpException;
use Krag\Sroute\Router;
use Krag\Sroute\SrouteException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RouterTest extends TestCase
{
    /** @return list<array{string, string, array<string, string>|null}> */
    public static function addresses(): array
    {
        return [
            ['/', '/', []], ['/about', '/about/', []], ['about', '/about', []],
            ['/p/{id}', '/p/5', ['id' => '5']], ['/p/{id}', '/p/5/6', null], ['/p/{id}', '/p/', null],
            ['/p/{id:int}', '/p/5', ['id' => '5']], ['/p/{id:int}', '/p/5a', null], ['/p/{id:int}', '/p/-5', null], ["/p/{id:int}", "/p/5\n", null],
            ['/b/{s:slug}', '/b/clay-pot', ['s' => 'clay-pot']], ['/b/{s:slug}', '/b/Clay_pot', null],
            ['/f/{path:any}', '/f/a/b.txt', ['path' => 'a/b.txt']], ['/{a}/{b}', '/x/y', ['a' => 'x', 'b' => 'y']],
            ['/a.b', '/aXb', null], ['/a+b', '/aab', null], ['/s/{w}', '/s/caf%C3%A9%20x', ['w' => 'café x']],
        ];
    }

    /** @param array<string, string>|null $values */
    #[DataProvider('addresses')]
    public function test_addresses(string $route, string $path, ?array $values): void
    {
        $router = new Router;
        $router->get($route, 'x');
        if ($values === null) {
            $this->expectException(HttpException::class);
            $this->expectExceptionCode(404);
        }
        $this->assertSame($values, $router->match('GET', $path)[1]);
    }

    public function test_the_wrong_method_says_which_are_right(): void
    {
        $router = new Router;
        $router->get('/a', 'x');
        $router->delete('/a', 'y');
        $this->assertSame('x', $router->match('HEAD', '/a')[0]->handler);
        try {
            $router->match('POST', '/a');
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame([405, 'GET, DELETE, HEAD'], [$e->status, $e->headers['Allow']]);
        }
    }

    public function test_making_addresses(): void
    {
        $router = new Router;
        $router->get('/p/{id:int}/{name}', 'x')->name('p');
        $this->assertSame('/p/5/a%2Fb?page=2', $router->named('p')->address(['id' => 5, 'name' => 'a/b', 'page' => 2]));
        $this->expectException(SrouteException::class);
        $router->named('p')->address(['id' => 5]);
    }

    public function test_unreadable_addresses_are_refused(): void
    {
        foreach (['/{id:nope}', '/{a}/{a}', '/{1x}', '/{}'] as $path) {
            try {
                (new Router)->get($path, 'x');
                $this->fail($path);
            } catch (SrouteException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
