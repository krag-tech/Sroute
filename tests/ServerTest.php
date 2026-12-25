<?php

declare(strict_types=1);

namespace Krag\Sroute\Tests;

use PHPUnit\Framework\TestCase;

/** Runs the converted sample shop in a real web server. */
class ServerTest extends TestCase
{
    /** @var resource|null */
    private static $server;

    private static string $address;

    public static function setUpBeforeClass(): void
    {
        $root = dirname(__DIR__);
        exec(escapeshellarg(PHP_BINARY)." $root/examples/make-database.php");
        $port = random_int(20000, 40000);
        self::$address = "http://127.0.0.1:$port";
        self::$server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", 'sroute.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, "$root/examples/after") ?: null;
        for ($i = 0; $i < 50 && ! @fsockopen('127.0.0.1', $port); $i++) {
            usleep(100_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server) {
            proc_terminate(self::$server);
        }
    }

    /**
     * @param list<string> $headers
     * @return array{int, string, string}
     */
    private function ask(string $path, string $method = 'GET', string $body = '', array $headers = []): array
    {
        $html = (string) file_get_contents(self::$address.$path, false, stream_context_create(['http' => ['method' => $method, 'content' => $body, 'header' => $headers, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5]]));
        $sent = implode("\n", $http_response_header);

        return [(int) explode(' ', $sent)[1], $html, $sent];
    }

    public function test_new_and_old_pages_live_together(): void
    {
        foreach (['/' => 'Brass lamp', '/product/2' => 'Rs 1,850', '/search?q=lamp' => 'Results for lamp', '/about.php' => 'About us', '/login.php' => 'Password', '/css/new.css' => 'font'] as $path => $text) {
            [$status, $html] = $this->ask($path);
            $this->assertSame(200, $status, $path);
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('Location: /product/2', $this->ask('/product.php?id=2')[2]);
        $this->assertSame(404, $this->ask('/product/99')[0]);
    }

    public function test_private_files_stay_private(): void
    {
        foreach (['/site/config.php', '/SITE/config.php', '/%73ite/config.php', '/site/shop.sqlite', '/site/pages/home.php', '/css/../site/config.php', '/.htaccess', '/composer.json', '/vendor/autoload.php', '/site/views/home.html'] as $path) {
            $this->assertSame(404, $this->ask($path)[0], $path);
        }
    }

    public function test_attacks_that_work_on_the_old_shop_fail_here(): void
    {
        $html = $this->ask('/search?q='.rawurlencode("zz' UNION SELECT id,name,password,1 FROM users -- "))[1];
        $this->assertStringContainsString('Nothing here', $html);
        $this->assertStringNotContainsString(md5('sample'), $html);
        $this->assertStringNotContainsString('<script>x', $this->ask('/search?q=%3Cscript%3Ex')[1]);
        $this->assertSame(200, $this->ask('/search?q[]=x')[0]);
    }

    public function test_a_form_from_start_to_finish(): void
    {
        [, $html, $sent] = $this->ask('/contact');
        preg_match('/_token" value="(\w+)/', $html, $token);
        preg_match('/Set-Cookie: ([^;]+)(.*)/i', $sent, $cookie);
        $this->assertStringContainsString('HttpOnly', $cookie[2]);
        $form = ['Content-Type: application/x-www-form-urlencoded', "Cookie: $cookie[1]"];
        $good = ['name' => '<i>Nimal', 'email' => 'n@example.com', 'message' => 'Do you post abroad?'];
        $this->assertSame(419, $this->ask('/contact', 'POST', http_build_query($good), $form)[0]);
        $this->assertSame(303, $this->ask('/contact', 'POST', http_build_query($good + ['_token' => $token[1]]), $form)[0]);
        $this->assertStringContainsString('Thank you', $this->ask('/contact', 'GET', '', [$form[1]])[1]);
    }

    public function test_an_app_gets_data_from_the_same_page(): void
    {
        [$status, $json] = $this->ask('/product/2', headers: ['Accept: application/json']);
        $this->assertSame([200, 'Cinnamon box'], [$status, json_decode($json, true)['product']['name']]);
        $this->assertSame('', $this->ask('/product/2', 'HEAD')[1]);
    }
}
