<?php

declare(strict_types=1);

namespace Krag\Sroute;

/**
 * Reads old PHP files and points out lines worth a look. It reads the code and never runs it.
 * It works from patterns, so it can miss things and can warn about code that is fine.
 */
class Scanner
{
    private const INPUT = ['$_GET', '$_POST', '$_REQUEST', '$_COOKIE', '$_SERVER'];

    private const CLEANERS = ['htmlspecialchars', 'htmlentities', 'intval', 'floatval', 'strip_tags', 'urlencode', 'rawurlencode', 'json_encode', 'count', 'number_format', 'isset', 'empty', 'md5', 'text'];

    /** @return list<array{file: string, lines: int, mixed: bool, found: list<array{level: string, line: int, text: string}>}> riskiest first */
    public function folder(string $folder): array
    {
        $folder = rtrim($folder, '/');
        if (! is_dir($folder)) {
            throw new SrouteException("There is no folder at $folder.");
        }
        $skip = fn (\SplFileInfo $f) => ! in_array($f->getFilename(), ['vendor', 'node_modules', '.git'], true) && ! ($f->getFilename() === 'site' && is_file("$folder/sroute.php")) && ! $f->isLink();
        $files = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS), $skip));
        $report = [];
        foreach ($files as $file) {
            if (in_array(strtolower($file->getExtension()), ['php', 'phtml', 'inc'], true) && $file->getFilename() !== 'sroute.php') {
                $report[] = ['file' => substr($file->getPathname(), strlen($folder) + 1)] + $this->code((string) file_get_contents($file->getPathname()));
            }
        }
        $score = fn (array $f) => array_sum(array_map(fn ($x) => ['danger' => 100, 'fix' => 10, 'tidy' => 1][$x['level']], $f['found']));
        usort($report, fn ($a, $b) => $score($b) <=> $score($a) ?: strcmp($a['file'], $b['file']));

        return $report;
    }

    /** @return array{lines: int, mixed: bool, found: list<array{level: string, line: int, text: string}>} */
    public function code(string $source): array
    {
        try {
            $tokens = \PhpToken::tokenize($source);
        } catch (\Throwable) {
            $tokens = [];
        }
        $tokens = array_values(array_filter($tokens, fn ($t) => ! $t->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])));
        $found = [];
        $add = function (string $level, int $line, string $text) use (&$found) {
            $found["$line $text"] = compact('level', 'line', 'text');
        };
        $sql = $html = $postForm = $token = false;
        // Names that hold something a visitor sent, and names that hold rows from the database.
        $dirty = $stored = $numbers = [];
        foreach ($this->statements($tokens) as $part) {
            $first = $part[0];
            $words = array_map(fn ($t) => $t->is([T_STRING, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED]) ? strtolower(ltrim($t->text, '\\')) : $t->text, $part);
            $calls = array_values(array_filter($words, fn ($w, $i) => ($words[$i + 1] ?? '') === '(' && ! in_array($words[$i - 1] ?? '', ['->', '::', 'function', 'new', '?->'], true), ARRAY_FILTER_USE_BOTH));
            $variables = array_filter($part, fn ($t) => $t->is(T_VARIABLE));
            $sent = (bool) array_filter($variables, fn ($t) => in_array($t->text, self::INPUT, true) || isset($dirty[$t->text]));
            $cleaned = (bool) array_intersect($calls, self::CLEANERS) || (bool) array_filter($part, fn ($t) => $t->is([T_INT_CAST, T_DOUBLE_CAST, T_BOOL_CAST]));
            $number = (bool) array_intersect($calls, ['intval', 'floatval', 'count']) || (bool) array_filter($part, fn ($t) => $t->is([T_INT_CAST, T_DOUBLE_CAST, T_BOOL_CAST]));
            $strings = implode(' ', array_map(fn ($t) => $t->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML]) ? $t->text : '', $part));

            $reads = (bool) preg_grep('/^(query|fetch\w*|mysqli?_(query|fetch)\w*|get_result)$/', $words);
            $rows = $reads || array_filter($variables, fn ($t) => isset($stored[$t->text]));
            foreach ($part as $i => $t) {
                // $name = ..., and foreach (... as $name)
                if ($t->is(T_VARIABLE) && (($words[$i + 1] ?? '') === '=' || ($words[$i - 1] ?? '') === 'as' || ($words[$i - 1] ?? '') === '=>')) {
                    unset($dirty[$t->text], $stored[$t->text], $numbers[$t->text]);
                    if ($number) {
                        $numbers[$t->text] = true;
                    }
                    if ($rows) {
                        $stored[$t->text] = true;
                    } elseif ($sent && ! $cleaned) {
                        $dirty[$t->text] = true;
                    }
                }
            }
            if ($first->is(T_INLINE_HTML)) {
                $html = $html || (bool) preg_match('/<(html|body|div|table|form|p|h1|ul)\b/i', $first->text);
                $postForm = $postForm || (bool) preg_match('/<form[^>]*method=["\']?post/i', $first->text);
                $token = $token || (bool) preg_match('/name=["\']?_?(csrf|token)/i', $first->text);

                continue;
            }
            $postForm = $postForm || (bool) preg_match('/<form[^>]*method=[\\\\"\']*post/i', $strings);
            $token = $token || (bool) preg_match('/csrf|_token/i', $strings);
            if (preg_match('/\b(select\s.+\sfrom|insert\s+into|update\s+\S+\s+set|delete\s+from)\b/is', $strings)) {
                $sql = true;
                // Only variables joined to text with a dot, or written inside the quotes.
                $inQuery = array_filter($variables, fn ($i) => ! isset($numbers[$part[$i]->text]) && array_filter([$part[$i - 1] ?? null, $part[$i + 1] ?? null], fn ($t) => $t !== null && ($t->text === '.' || $t->is([T_ENCAPSED_AND_WHITESPACE, T_CURLY_OPEN]))), ARRAY_FILTER_USE_KEY);
                if ($sent && ! $number && ! in_array('execute', $words, true)) {
                    $add('danger', $first->line, 'What a visitor types goes straight into a database query (SQL injection)');
                } elseif ($inQuery && ! in_array('execute', $words, true) && ! $number) {
                    $add('fix', $first->line, 'A database query is built by joining text. Use ? and pass the values separately');
                }
            }
            if (($first->is([T_ECHO, T_PRINT]) || $first->is(T_OPEN_TAG_WITH_ECHO)) && $sent && ! $cleaned) {
                $add('danger', $first->line, 'What a visitor types is printed without cleaning it (XSS)');
            }
            if (($first->is([T_ECHO, T_PRINT]) || $first->is(T_OPEN_TAG_WITH_ECHO)) && ! $sent && ! $cleaned && array_filter($variables, fn ($t) => isset($stored[$t->text]))) {
                $add('fix', $first->line, 'Text from the database is printed without cleaning it. It may have come from a visitor');
            }
            if ($first->is([T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE]) && $sent) {
                $add('danger', $first->line, 'A visitor can choose which file is loaded');
            }
            foreach (['eval', ...array_intersect($calls, ['exec', 'system', 'shell_exec', 'passthru', 'popen', 'unserialize'])] as $call) {
                if (in_array($call, $words, true) && $sent) {
                    $add('danger', $first->line, "What a visitor sends reaches $call()");
                }
            }
            if (in_array('extract', $calls, true) && $sent) {
                $add('danger', $first->line, 'extract() lets a visitor set any variable in this file');
            }
            if (array_intersect($calls, ['md5', 'sha1']) && preg_match('/pass|pwd/i', implode(' ', $words))) {
                $add('danger', $first->line, 'A password is stored with md5 or sha1. Use password_hash()');
            }
            if (array_filter($calls, fn ($c) => str_starts_with($c, 'mysql_'))) {
                $add('fix', $first->line, 'mysql_ functions were removed in PHP 7');
            }
            if ($this->writtenPassword($part, $words)) {
                $add('fix', $first->line, 'A database password is written in this file. Move it to site/config.php');
            }
            if (in_array('move_uploaded_file', $calls, true)) {
                $add('fix', $first->line, 'Files are uploaded here. Check the type, the size and the name');
            }
        }
        if ($postForm && ! $token) {
            $add('fix', 1, 'A form has no protection against being sent from another website (CSRF)');
        }
        if ($sql && $html) {
            $add('tidy', 1, 'Database work and page design are in the same file');
        }
        $found = array_values($found);
        $rank = ['danger' => 0, 'fix' => 1, 'tidy' => 2];
        usort($found, fn ($a, $b) => $rank[$a['level']] <=> $rank[$b['level']] ?: $a['line'] <=> $b['line']);

        return ['lines' => substr_count($source, "\n") + 1, 'mixed' => $sql && $html, 'found' => $found];
    }

    /**
     * @param  list<\PhpToken>  $tokens
     * @return iterable<list<\PhpToken>>
     */
    private function statements(array $tokens): iterable
    {
        $part = [];
        foreach ($tokens as $token) {
            if ($token->is(T_INLINE_HTML)) {
                if ($part) {
                    yield $part;
                }
                yield [$token];
                $part = [];
            } elseif ($token->is([T_OPEN_TAG, T_CLOSE_TAG]) || in_array($token->text, [';', '{', '}'], true) && ! $token->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                // "{$name}" inside a string also ends with }, so only stop when we aren't in a string.
                if ($token->text === '}' && $this->inString($part)) {
                    $part[] = $token;

                    continue;
                }
                if ($part) {
                    yield $part;
                }
                $part = [];
            } else {
                $part[] = $token;
            }
        }
        if ($part) {
            yield $part;
        }
    }

    /** @param list<\PhpToken> $part */
    private function inString(array $part): bool
    {
        return count(array_filter($part, fn ($t) => $t->text === '"')) % 2 === 1
            || count(array_filter($part, fn ($t) => $t->is(T_START_HEREDOC))) > count(array_filter($part, fn ($t) => $t->is(T_END_HEREDOC)));
    }

    /**
     * @param  list<\PhpToken>  $part
     * @param  list<string>  $words
     */
    private function writtenPassword(array $part, array $words): bool
    {
        foreach ($words as $i => $word) {
            if (in_array($word, ['mysqli_connect', 'mysql_connect', 'mysqli', 'pdo'], true) && ($words[$i + 1] ?? '') === '(') {
                // The password is the third value.
                $commas = $deep = 0;
                for ($n = $i + 2; isset($part[$n]); $n++) {
                    $text = $part[$n]->text;
                    $deep += ($text === '(' ? 1 : 0) - ($text === ')' ? 1 : 0);
                    if ($text === ',' && $deep === 0) {
                        $commas++;
                    } elseif ($commas === 2 && $deep === 0) {
                        return $part[$n]->is(T_CONSTANT_ENCAPSED_STRING) && strlen($text) > 2;
                    }
                }
            }
        }

        return $part[0]->is(T_VARIABLE) && preg_match('/pass|pwd/i', $part[0]->text) && ($words[1] ?? '') === '=' && count($part) === 3 && $part[2]->is(T_CONSTANT_ENCAPSED_STRING) && strlen($part[2]->text) > 2;
    }
}
