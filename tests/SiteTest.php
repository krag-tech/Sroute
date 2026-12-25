<?php

declare(strict_types=1);

namespace Krag\Sroute\Tests;

use Krag\Sroute\Db;
use Krag\Sroute\InvalidInput;
use Krag\Sroute\Request;
use Krag\Sroute\Response;
use Krag\Sroute\Scanner;
use Krag\Sroute\Session;
use Krag\Sroute\Site;
use Krag\Sroute\SrouteException;
use Krag\Sroute\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function Krag\Sroute\json;
use function Krag\Sroute\redirect;
use function Krag\Sroute\stop;

class SiteTest extends TestCase
{
    private string $folder;

    private Site $site;

    protected function setUp(): void
    {
        ini_set('error_log', '/dev/null');
        $_SESSION = [];
        $this->folder = sys_get_temp_dir().'/sroute-site-'.bin2hex(random_bytes(4));
        mkdir("$this->folder/site/pages", 0777, true);
        mkdir("$this->folder/site/views/errors", 0777, true);
        $this->write('views/show.html', '<p>{{ item }}</p>{{ errors.name }}|{{ old.name }}|{{ old.password }}|{{ notice }}');
        $this->write('pages/item.php', '<?php return Krag\Sroute\page("show", ["item" => $id, "secret" => "hush"])->share("item");');
        $this->write('pages/old.php', '<?php echo "printed "; echo $id; ?> html');
        $this->write('pages/form.php', '<?php if (Krag\Sroute\sent()) { Krag\Sroute\validate(["name" => "required"]); Krag\Sroute\notice("Saved"); return Krag\Sroute\redirect("/form"); } return Krag\Sroute\page("show", ["item" => "f"]);');
        $this->site = new Site($this->folder, ['database' => ['dsn' => 'sqlite::memory:']]);
    }

    protected function tearDown(): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->folder, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $f) {
            $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir($this->folder);
    }

    private function write(string $file, string $text): void
    {
        file_put_contents("$this->folder/site/$file", $text);
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     * @param array<string, mixed> $query
     */
    private function ask(string $method, string $path, array $body = [], array $headers = [], array $query = [], string $base = ''): Response
    {
        return $this->site->handle(new Request($method, $path, $query, $body, $headers, $base));
    }

    public function test_a_page_shows_html_and_shares_only_what_it_lists(): void
    {
        $this->site->get('/item/{id}', 'item');
        $html = $this->ask('GET', '/item/%3Cb%3E', headers: ['accept' => 'text/html,application/json']);
        $this->assertStringContainsString('<p>&lt;b&gt;</p>', $html->body);
        $json = $this->ask('GET', '/item/5', headers: ['accept' => 'application/json']);
        $this->assertSame('{"item":"5"}', $json->body);
        $this->assertSame('nosniff', $json->headers['X-Content-Type-Options']);
    }

    public function test_every_kind_of_handler(): void
    {
        $this->site->get('/old/{id}', 'old');
        $this->site->get('/f/{a}/{b}', fn (string $a, string $b) => "$a-$b");
        $this->site->get('/c/{x}', [Sample::class, 'show']);
        $this->site->get('/s/{x}', Sample::class.'@show');
        $this->site->get('/j', fn () => json(['a' => '</script>'], 201));
        $this->assertSame('printed 7 html', $this->ask('GET', '/old/7')->body);
        $this->assertSame('x-y', $this->ask('GET', '/f/x/y')->body);
        $this->assertSame('sample z', $this->ask('GET', '/c/z')->body);
        $this->assertSame('sample z', $this->ask('GET', '/s/z')->body);
        $this->assertSame([201, '{"a":"\u003C/script\u003E"}'], [$this->ask('GET', '/j')->status, $this->ask('GET', '/j')->body]);
    }

    public function test_a_misspelled_guard_closes_the_site_instead_of_opening_the_page(): void
    {
        $this->site->guard('auth', fn () => false);
        $this->site->get('/private', fn () => 'secret page')->guard('atuh');
        $this->site->get('/open', fn () => 'hi');
        foreach (['/private', '/open'] as $path) {
            $r = $this->ask('GET', $path);
            $this->assertSame(500, $r->status);
            $this->assertStringNotContainsString('secret', $r->body);
        }
    }

    public function test_guards_run_in_order_and_can_stop(): void
    {
        $seen = [];
        $this->site->guard('a', function () use (&$seen) { $seen[] = 'a'; });
        $this->site->guard('b', function () use (&$seen) { $seen[] = 'b'; return redirect('/login'); });
        $this->site->guard('no', fn () => false);
        $this->site->get('/x', fn () => 'x')->guard('a', 'b');
        $this->site->get('/y', fn () => 'y')->guard('no');
        $this->site->get('/z', fn () => 'z')->guard('a');
        $this->assertSame([303, '/login'], [$this->ask('GET', '/x')->status, $this->ask('GET', '/x')->headers['Location']]);
        $this->assertSame(['a', 'b', 'a', 'b'], $seen);
        $this->assertSame(403, $this->ask('GET', '/y')->status);
        $this->assertSame('z', $this->ask('GET', '/z')->body);
    }

    public function test_forms_need_the_token(): void
    {
        $this->site->form('/form', 'form');
        $this->site->post('/pay', fn () => 'paid')->withoutToken();
        $this->site->post('/api', fn () => json(['ok' => true]));
        $this->assertSame(419, $this->ask('POST', '/form', ['name' => 'A'])->status);
        $this->assertSame(419, $this->ask('POST', '/form', ['name' => 'A', '_token' => ''])->status);
        $this->assertSame(419, $this->ask('POST', '/form', ['name' => 'A', '_token' => ['x']])->status);
        $token = Session::token();
        $this->assertSame(303, $this->ask('POST', '/form', ['name' => 'A', '_token' => $token])->status);
        $this->assertStringContainsString('|Saved', $this->ask('GET', '/form')->body);
        $this->assertStringNotContainsString('|Saved', $this->ask('GET', '/form')->body);
        $this->assertSame('paid', $this->ask('POST', '/pay')->body);
        $this->assertSame(200, $this->ask('POST', '/api', [], ['content-type' => 'application/json; charset=utf-8'])->status);
        $this->assertSame(419, $this->ask('POST', '/api', [], ['content-type' => 'text/plain'])->status);
        $this->assertSame(200, $this->ask('POST', '/api', [], ['x-csrf-token' => $token])->status);
    }

    public function test_a_wrong_form_goes_back_with_what_was_typed_but_never_the_password(): void
    {
        $this->site->form('/form', 'form');
        $body = ['name' => ' ', 'password' => 'hush', '_token' => Session::token()];
        $r = $this->ask('POST', '/form', $body, ['referer' => 'https://shop.example/form?x=1', 'host' => 'shop.example']);
        $this->assertSame([303, '/form?x=1'], [$r->status, $r->headers['Location']]);
        $page = $this->ask('GET', '/form')->body;
        $this->assertStringContainsString('Name is needed.', $page);
        $this->assertStringNotContainsString('hush', $page);
        $this->assertSame('/form', $this->ask('POST', '/form', $body, ['referer' => 'https://evil.example/x', 'host' => 'shop.example'])->headers['Location']);
        $this->assertSame(422, $this->ask('POST', '/form', $body, ['accept' => 'application/json'])->status);
    }

    public function test_old_addresses_move_to_the_new_ones(): void
    {
        $this->site->get('/product/{id:int}', fn (string $id) => $id)->replaces('/product.php', '/item.php?pid={id}');
        $this->site->form('/contact', fn () => 'c')->replaces('contact.php');
        $r = $this->ask('GET', '/product.php', query: ['id' => '5', 'from' => 'ad']);
        $this->assertSame([301, '/product/5?from=ad'], [$r->status, $r->headers['Location']]);
        $this->assertSame('/shop/product/7', $this->ask('GET', '/item.php', query: ['pid' => '7'], base: '/shop')->headers['Location']);
        $this->assertSame(404, $this->ask('GET', '/product.php')->status);
        $this->assertSame(404, $this->ask('GET', '/product.php', query: ['id' => ['x']])->status);
        $this->assertSame(308, $this->ask('POST', '/contact.php')->status);
        $this->assertSame('/product/%2F%2Fevil.example', $this->ask('GET', '/product.php', query: ['id' => '//evil.example'])->headers['Location']);
    }

    public function test_redirects_stay_on_this_site(): void
    {
        foreach (['//evil.example', 'https://evil.example', '/\\evil.example', "/a\nX: y", "/\t/evil.example", 'javascript:alert(1)', ''] as $to) {
            try {
                Response::redirect($to);
                $this->fail($to);
            } catch (SrouteException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('https://pay.example/x', Response::redirect('https://pay.example/x', elsewhere: true)->headers['Location']);
        $this->site->get('/go', fn () => redirect('/cart'));
        $this->assertSame('/shop/cart', $this->ask('GET', '/go', base: '/shop')->headers['Location']);
    }

    public function test_only_listed_apps_may_read_the_site(): void
    {
        $this->site->allow('https://app.example');
        $this->site->get('/item/{id}', 'item');
        $this->assertSame('https://app.example', $this->ask('GET', '/item/1', headers: ['origin' => 'https://app.example'])->headers['Access-Control-Allow-Origin']);
        $this->assertArrayNotHasKey('Access-Control-Allow-Origin', $this->ask('GET', '/item/1', headers: ['origin' => 'https://app.example.evil'])->headers);
        $before = ['access-control-request-method' => 'POST'];
        $this->assertSame(204, $this->ask('OPTIONS', '/item/1', headers: $before + ['origin' => 'https://app.example'])->status);
        $this->assertSame(403, $this->ask('OPTIONS', '/item/1', headers: $before + ['origin' => 'https://evil.example'])->status);
        $this->expectException(SrouteException::class);
        $this->site->allow('*');
    }

    public function test_errors_hide_details_unless_debug_is_on(): void
    {
        $this->write('views/errors/404.html', 'Lost: {{ message }}');
        $this->site->get('/bang', fn () => throw new \RuntimeException('password is hush'));
        $this->site->get('/half', function () { echo 'half a page'; throw new \RuntimeException('x'); });
        $this->site->get('/stop', fn () => stop(404, 'No <b>'));
        $this->site->get('/list', fn () => [1]);
        $this->assertSame('Lost: Page not found.', $this->ask('GET', '/nope')->body);
        $this->assertSame('Lost: No &lt;b&gt;', $this->ask('GET', '/stop')->body);
        $this->assertStringNotContainsString('hush', $this->ask('GET', '/bang')->body);
        $this->assertStringNotContainsString('half', $this->ask('GET', '/half')->body);
        $this->assertSame(500, $this->ask('GET', '/list')->status);
        $this->assertSame('{"message":"Page not found."}', $this->ask('GET', '/nope', headers: ['accept' => 'application/json'])->body);
        $this->assertSame(405, $this->ask('POST', '/bang')->status);
        $debug = new Site($this->folder, ['debug' => true]);
        $debug->get('/bang', fn () => throw new \RuntimeException('the reason'));
        $this->assertStringContainsString('the reason', $debug->handle(new Request('GET', '/bang'))->body);
    }

    public function test_page_names_cannot_leave_the_folder(): void
    {
        foreach (['../config', '/etc/passwd', 'a.b', "item\n"] as $name) {
            $this->site = new Site($this->folder);
            $this->site->get('/x', $name);
            $this->assertSame(500, $this->ask('GET', '/x')->status);
        }
    }

    public function test_an_address_value_cannot_replace_the_page_file(): void
    {
        $this->write('pages/names.php', '<?php return ($file ?? "")."|".implode(",", array_keys(get_defined_vars()));');
        $this->site->get('/n/{file}', 'names');
        $this->assertSame('evil|file', $this->ask('GET', '/n/evil')->body);
    }

    public function test_database(): void
    {
        $db = $this->site->db();
        $db->run('CREATE TABLE things (id INTEGER PRIMARY KEY, name TEXT, n INTEGER)');
        $id = $db->insert('things', ['name' => "Robert'); DROP TABLE things;--", 'n' => null]);
        $this->assertSame("Robert'); DROP TABLE things;--", $db->find('things', $id)['name'] ?? null);
        $this->assertSame(1, $db->update('things', $id, ['name' => 'B', 'n' => 3]));
        $this->assertSame([['name' => 'B']], $db->all('SELECT name FROM things WHERE n = :n', ['n' => 3]));
        $this->assertNull($db->find('things', '1 OR 1=1'));
        $this->assertSame(1, $db->value('SELECT COUNT(*) FROM things'));
        try {
            $db->together(function (Db $db) { $db->insert('things', ['name' => 'C']); throw new \LogicException; });
        } catch (\LogicException) {
        }
        $this->assertSame(1, $db->value('SELECT COUNT(*) FROM things'));
        $this->assertSame(1, $db->delete('things', $id));
        foreach ([fn () => $db->find('things; --', 1), fn () => $db->insert('things', ['name) --' => 1]), fn () => $db->run('SELECT ?', [[1]])] as $try) {
            try {
                $try();
                $this->fail();
            } catch (SrouteException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_form_checks(): void
    {
        $clean = Validator::check(['name' => ' Nimal ', 'age' => '30', 'extra' => 'x', 'size' => 'M', 'email' => 'a@example.com'], ['name' => 'required|max:5', 'age' => 'int|min:18', 'size' => 'in:S,M', 'email' => 'required|email', 'note' => 'max:5']);
        $this->assertSame(['name' => 'Nimal', 'age' => 30, 'size' => 'M', 'email' => 'a@example.com', 'note' => null], $clean);
        foreach ([['a' => ''], ['a' => ['x']], ['a' => 'toolong'], []] as $input) {
            try {
                Validator::check($input, ['a' => 'required|max:3']);
                $this->fail();
            } catch (InvalidInput $e) {
                $this->assertSame(['a'], array_keys($e->errors));
            }
        }
        $this->expectException(SrouteException::class);
        Validator::check(['a' => 'x'], ['a' => 'requird']);
    }

    public function test_dates_and_checkboxes(): void
    {
        $rules = ['on' => 'bool', 'off' => 'bool', 'day' => 'date'];
        $this->assertSame(['on' => true, 'off' => false, 'day' => '2024-02-29'], Validator::check(['on' => '1', 'day' => '2024-02-29'], $rules));
        $this->expectException(InvalidInput::class);
        Validator::check(['day' => '2023-02-29'], $rules);
    }

    /** @return list<array{string, list<string>}> */
    public static function oldCode(): array
    {
        return [
            ['<?php $db->query("SELECT * FROM a WHERE id = $_GET[id]");', ['danger']],
            ['<?php $id = $_GET["id"]; mysqli_query($c, "DELETE FROM a WHERE id = " . $id);', ['danger']],
            ['<?php $id = $_POST["x"]; $sql = "SELECT * FROM a WHERE b = \'{$id}\'";', ['danger']],
            ['<?php $id = (int) $_GET["id"]; $db->query("SELECT * FROM a WHERE id = $id");', []],
            ['<?php $db->query("SELECT * FROM a WHERE id = $id");', ['fix']],
            ['<?php $db->query("SELECT * FROM a WHERE b = \'" . htmlspecialchars($_GET["b"]) . "\'");', ['danger']],
            ['<?php $s = $db->prepare("SELECT * FROM a WHERE id = ?"); $s->execute([$_GET["id"]]);', []],
            ['<?php foreach ($db->query("SELECT * FROM a") as $row) { $n = 1; }', []],
            ['<?php echo $_GET["q"];', ['danger']], ['<?= $_GET["q"] ?>', ['danger']], ['<?php echo htmlspecialchars($_GET["q"]);', []],
            ['<?php $r = $db->query("SELECT * FROM a")->fetch(); echo $r["name"];', ['fix']],
            ['<?php include $_GET["page"] . ".php";', ['danger']], ['<?php include "a.php";', []], ['<?php eval($_POST["x"]);', ['danger']],
            ['<?php $p = md5($_POST["password"]);', ['danger']], ['<?php $c = mysqli_connect("h", "u", "secret1", "d");', ['fix']], ['<?php $c = mysqli_connect("h", "u", getenv("P"), "d");', []],
            ['<form method="post"></form>', ['fix']], ['<form method="post"><input name="csrf_token"></form>', []], ['<?php // echo $_GET["q"];', []], ['<?php echo "unfinished', []],
        ];
    }

    /** @param list<string> $levels */
    #[DataProvider('oldCode')]
    public function test_the_scanner(string $code, array $levels): void
    {
        $this->assertSame($levels, array_column((new Scanner)->code($code)['found'], 'level'));
    }
}

class Sample
{
    public function show(string $x): string
    {
        return "sample $x";
    }
}
