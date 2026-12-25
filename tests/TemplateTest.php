<?php

declare(strict_types=1);

namespace Krag\Sroute\Tests;

use Krag\Sroute\SrouteException;
use Krag\Sroute\Template;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TemplateTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir().'/sroute-views-'.bin2hex(random_bytes(4));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob("$this->folder/*") ?: []);
        rmdir($this->folder);
    }

    /** @param array<string, mixed> $data */
    private function show(string $html, array $data = []): string
    {
        file_put_contents("$this->folder/v.html", $html);

        return (new Template($this->folder))->render('v', $data);
    }

    /** @return list<array{string, array<string, mixed>, string}> */
    public static function good(): array
    {
        $object = new class
        {
            public string $name = 'obj';

            protected string $hidden = 'secret';

            public function wipe(): string
            {
                return 'called';
            }
        };

        return [
            ['Hi {{ name }}', ['name' => '<b>"\'&'], 'Hi &lt;b&gt;&quot;&#039;&amp;'], ['{{ a|raw }}', ['a' => '<b>'], '<b>'], ['{{ a|raw|upper }}', ['a' => '<b>'], '&lt;B&gt;'],
            ['{{ a.b.c }}', ['a' => ['b' => ['c' => 1]]], '1'], ['[{{ nope.x }}]', [], '[]'], ['{{ o.name }}{{ o.hidden }}{{ o.wipe }}', ['o' => $object], 'obj'],
            ['{% if a and not b %}1{% else %}2{% endif %}', ['a' => 1], '1'], ['{% if a == 2 or b > 3 %}y{% endif %}', ['b' => 4], 'y'], ["{% if s == 'it\\'s' %}y{% endif %}", ['s' => "it's"], 'y'],
            ['{% if (a or b) and c %}y{% else %}n{% endif %}', ['a' => 1], 'n'], ['{% if n > -1 %}y{% endif %}', ['n' => 0], 'y'],
            ['{% for x in l %}{{ loop.index }}{{ x }}{% if not loop.first %}!{% endif %}{% endfor %}', ['l' => ['a', 'b']], '1a2b!'], ['{% for x in l %}{{ x }}{% else %}none{% endfor %}', ['l' => []], 'none'],
            ['{% for x in l %}{% for y in x %}{{ y }}{% endfor %};{% endfor %}{{ x }}', ['l' => [[1, 2], [3]]], '12;3;'],
            ['{{ p|number }} {{ p|number(2) }}', ['p' => 2400.5], '2,401 2,400.50'], ["{{ d|date('Y') }}", ['d' => '2024-02-03'], '2024'], ["{{ x|default('-') }}", [], '-'], ['a{# note {{ x }} #}b', [], 'ab'],
            ['{{ l|count }}{{ l|join }}', ['l' => ['a', '<b']], '2a, &lt;b'], ['<?php echo 1; ?>{{ a }}', ['a' => '{{ b }}'], '<?php echo 1; ?>{{ b }}'],
        ];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('good')]
    public function test_what_templates_show(string $html, array $data, string $expected): void
    {
        $this->assertSame($expected, $this->show($html, $data));
    }

    /** @return list<array{string}> */
    public static function bad(): array
    {
        return [['{% if a %}'], ['{% endif %}'], ['{% else %}'], ['{% for x in y %}{% endif %}'], ['{% what %}'], ['{{ a b }}'], ['{{ a| }}'], ['{{ a|system }}'], ['{{ a() }}'], ['{{ a.b( }}'], ['{{ }}'], ['{{ (a }}'], ['{{ l }}'], ["{% include '../x' %}"], ["{% include 'v' %}"], ["{% include 'gone' %}"], ['{{ a = 1 }}'], ['{{ `id` }}'], ['{% if a %}{% else %}{% else %}{% endif %}']];
    }

    #[DataProvider('bad')]
    public function test_mistakes_are_explained(string $html): void
    {
        $this->expectException(SrouteException::class);
        $this->show("line one\n$html", ['l' => [1], 'a' => 1]);
    }

    public function test_mistakes_say_where(): void
    {
        $this->expectExceptionMessage('v.html, line 3');
        $this->show("a\nb\n{% oops %}");
    }

    public function test_layout_and_include(): void
    {
        file_put_contents("$this->folder/frame.html", '<title>{{ title }}</title>{{ content }}');
        file_put_contents("$this->folder/item.html", '<i>{{ x }}</i>');
        $this->assertSame('<title>&lt;T</title><i>1</i><i>2</i>', trim($this->show("{% layout 'frame' %}{% for x in l %}{% include 'item' %}{% endfor %}", ['title' => '<T', 'l' => [1, 2]])));
        $this->expectException(SrouteException::class);
        (new Template($this->folder))->render('../v');
    }
}
