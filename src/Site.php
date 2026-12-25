<?php

declare(strict_types=1);

namespace Krag\Sroute;

/** The part you use in sroute.php. */
class Site
{
    private static ?self $current = null;

    public readonly Router $router;

    public readonly Template $views;

    public Request $request;

    /** @var array<string, callable> */
    private array $guards = [];

    /** @var list<string> */
    private array $apps = [];

    /** @var array<string, mixed> */
    protected array $config;

    private ?Db $db = null;

    /**
     * @param  string  $folder  the folder of the old site, where sroute.php is
     * @param  array<string, mixed>  $config  used on top of site/config.php. 'public' is the folder visitors can open, when it isn't $folder
     */
    public function __construct(public readonly string $folder, array $config = [])
    {
        $file = "$folder/site/config.php";
        $saved = is_file($file) ? require $file : [];
        if (! is_array($saved)) {
            throw new SrouteException('site/config.php must return a list of settings.');
        }
        $this->config = $config + $saved + ['debug' => false, 'database' => null, 'public' => $folder];
        $this->router = new Router;
        $this->views = new Template("$folder/site/views");
        $this->views->filter('link', fn ($path, ...$parts) => $this->link((string) $path, ...$parts));
        $this->request = new Request;
        self::$current = $this;
    }

    public static function current(): self
    {
        return self::$current ?? throw new SrouteException('Create a Site in sroute.php first.');
    }

    public function get(string $path, mixed $handler): Route
    {
        return $this->router->get($path, $handler);
    }

    public function post(string $path, mixed $handler): Route
    {
        return $this->router->post($path, $handler);
    }

    public function put(string $path, mixed $handler): Route
    {
        return $this->router->put($path, $handler);
    }

    public function patch(string $path, mixed $handler): Route
    {
        return $this->router->patch($path, $handler);
    }

    public function delete(string $path, mixed $handler): Route
    {
        return $this->router->delete($path, $handler);
    }

    /** A value from site/config.php. */
    public function setting(string $name, mixed $default = null): mixed
    {
        return $this->config[$name] ?? $default;
    }

    /** Shows a form and receives it with one page. */
    public function form(string $path, mixed $handler): FormRoutes
    {
        return new FormRoutes($this->router->get($path, $handler), $this->router->post($path, $handler));
    }

    /**
     * A check that runs before a page. Return true to go on, false to refuse, or a redirect().
     */
    public function guard(string $name, callable $check): static
    {
        $this->guards[$name] = $check;

        return $this;
    }

    /** Web addresses of separate frontends that may read this site, such as https://app.example.com. */
    public function allow(string ...$origins): static
    {
        foreach ($origins as $origin) {
            if (! preg_match('~^https?://[a-z0-9.-]+(?::\d+)?$~i', $origin)) {
                throw new SrouteException("allow() needs an address like https://app.example.com, not \"$origin\".");
            }
            $this->apps[] = strtolower($origin);
        }

        return $this;
    }

    public function db(): Db
    {
        if ($this->db === null) {
            $settings = $this->config['database'];
            if (! is_array($settings) || ! isset($settings['dsn'])) {
                throw new SrouteException("Add 'database' => ['dsn' => ..., 'user' => ..., 'password' => ...] to site/config.php.");
            }
            $this->db = new Db($settings['dsn'], $settings['user'] ?? null, $settings['password'] ?? null);
        }

        return $this->db;
    }

    /** @param array<string, scalar> $values */
    public function url(string $name, array $values = []): string
    {
        return $this->request->base.$this->router->named($name)->address($values);
    }

    public function link(string $path, mixed ...$parts): string
    {
        $end = implode('', array_map(fn ($p) => '/'.rawurlencode((string) $p), $parts));

        return $this->request->base.'/'.ltrim(rtrim($path, '/').$end, '/');
    }

    /** Answers the visitor. In sroute.php write: return $site->run(); */
    public function run(): bool
    {
        try {
            $this->request = Request::fromPhp();
        } catch (HttpException $e) {
            $this->error($e)->send();

            return true;
        }
        // PHP's own test server asks us first. Let it serve the old files, as Apache and nginx do.
        if (PHP_SAPI === 'cli-server' && $this->isOldFile($this->request->path)) {
            return false;
        }
        $this->handle($this->request)->send($this->request->method !== 'HEAD');

        return true;
    }

    public function handle(Request $request): Response
    {
        $this->request = $request;
        self::$current = $this;
        try {
            $this->checkSetup();
            $response = $this->fromAnotherApp($request) ?? $this->answer($request);
        } catch (InvalidInput $e) {
            $response = $this->backToForm($e);
        } catch (HttpException $e) {
            $response = $this->error($e);
        } catch (\Throwable $e) {
            error_log((string) $e);
            $response = $this->error(new HttpException(500, 'Something went wrong here.'), $e);
        }
        $response->headers += ['X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'SAMEORIGIN', 'Referrer-Policy' => 'strict-origin-when-cross-origin'];
        if ($this->apps) {
            $origin = $request->header('origin');
            $response->headers['Vary'] = 'Accept, Origin';
            if (in_array(strtolower($origin), $this->apps, true)) {
                $response->headers['Access-Control-Allow-Origin'] = $origin;
                $response->headers['Access-Control-Allow-Credentials'] = 'true';
            }
        }

        return $response;
    }

    /** A misspelled guard must never leave a page open, so it stops the whole site until it's fixed. */
    private function checkSetup(): void
    {
        foreach ($this->router->all() as $route) {
            foreach ($route->guards as $name) {
                if (! isset($this->guards[$name])) {
                    throw new SrouteException("The route {$route->path} uses the guard \"$name\", which doesn't exist. Guards here: ".(implode(', ', array_keys($this->guards)) ?: 'none').'.');
                }
            }
        }
    }

    private function fromAnotherApp(Request $request): ?Response
    {
        if ($request->method !== 'OPTIONS' || $request->header('access-control-request-method') === '') {
            return null;
        }
        if (! in_array(strtolower($request->header('origin')), $this->apps, true)) {
            throw new HttpException(403, 'That website may not use this one.');
        }

        return new Response('', 204, ['Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE', 'Access-Control-Allow-Headers' => 'Content-Type, X-CSRF-Token', 'Access-Control-Max-Age' => '3600']);
    }

    private function answer(Request $request): Response
    {
        $moved = $this->moved($request);
        if ($moved !== null) {
            return $moved;
        }
        [$route, $values] = $this->router->match($request->method, $request->path);
        if ($route->guards) {
            Session::start(); // so a guard can read a login made by an old page
        }
        foreach ($route->guards as $name) {
            $result = ($this->guards[$name])($request);
            if ($result instanceof Response) {
                return $result;
            }
            if ($result === false) {
                throw new HttpException(403, 'You may not open this page.');
            }
        }
        // Another website can't send JSON here without asking first, so only forms need the token.
        if ($route->checksToken && ! in_array($request->method, ['GET', 'HEAD'], true) && ! $request->isJson()
            && ! Session::tokenMatches($request->body['_token'] ?? $request->header('x-csrf-token'))) {
            throw new HttpException(419, 'This form is too old. Go back, reload the page and try again.');
        }

        return $this->call($route, $values);
    }

    /** Sends /product.php?id=5 to /product/5. */
    private function moved(Request $request): ?Response
    {
        foreach ($this->router->all() as $route) {
            foreach ($route->oldAddresses as $old) {
                [$path, $names] = explode('?', $old, 2) + [1 => ''];
                if ($request->path !== $path) {
                    continue;
                }
                parse_str($names, $map);
                $query = $request->query;
                $values = [];
                foreach ($route->params() as $param) {
                    $oldName = array_search('{'.$param.'}', $map, true) ?: $param;
                    if (! is_scalar($query[$oldName] ?? null) || (string) $query[$oldName] === '') {
                        throw new HttpException(404, 'Page not found.');
                    }
                    $values[$param] = $query[$oldName];
                    unset($query[$oldName]);
                }
                $to = $request->base.$route->address($values).($query ? '?'.http_build_query($query) : '');

                return Response::redirect($to, in_array($request->method, ['GET', 'HEAD'], true) ? 301 : 308);
            }
        }

        return null;
    }

    /** @param array<string, string> $values */
    private function call(Route $route, array $values): Response
    {
        $handler = $route->handler;
        if (is_string($handler) && str_contains($handler, '@')) {
            $handler = explode('@', $handler, 2);
        }
        if (is_array($handler)) {
            [$class, $method] = $handler + [1 => ''];
            if (! (is_string($class) ? class_exists($class) : is_object($class)) || ! method_exists($class, $method)) {
                throw new SrouteException("The route {$route->path} points to a class or method that doesn't exist.");
            }
            $handler = [is_string($class) ? new $class : $class, $method];
        } elseif (is_string($handler)) {
            $handler = $this->pageFile($handler);
            $values = [$values];
        }
        if (! is_callable($handler)) {
            throw new SrouteException("The route {$route->path} has nothing to run.");
        }
        $level = ob_get_level();
        ob_start();
        try {
            $result = $handler(...$values);
            $printed = (string) ob_get_clean();
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }

        return $this->respond($result, $printed);
    }

    private function pageFile(string $name): \Closure
    {
        if (! preg_match('~^[\w-]+(?:/[\w-]+)*$~D', $name)) {
            throw new SrouteException("\"$name\" is not a page name. Use the file's name in site/pages, without .php.");
        }
        $file = "$this->folder/site/pages/$name.php";
        if (! is_file($file)) {
            throw new SrouteException("There is no page at site/pages/$name.php.");
        }

        // The page sees the values from its address, such as $id, and nothing else.
        return static function (array $values) use ($file) {
            $page = static function () {
                extract(func_get_arg(1), EXTR_SKIP);

                return require func_get_arg(0);
            };

            return $page($file, $values);
        };
    }

    private function respond(mixed $result, string $printed): Response
    {
        if ($result instanceof Response) {
            return $result;
        }
        if ($result instanceof Page) {
            if ($result->shared !== null && $this->request->wantsJson()) {
                return Response::json(array_intersect_key($result->data, array_flip($result->shared)), $result->status);
            }
            $response = new Response($this->render($result->view, $result->data), $result->status);

            return $result->shared === null ? $response : $response->header('Vary', 'Accept');
        }
        if (is_string($result) || $result instanceof SafeHtml) {
            return new Response($printed.$result);
        }
        if (is_array($result)) {
            throw new SrouteException('A page returned a list. Use json($list) to send it as data, or page(\'view\', $list) to show it.');
        }

        // Old code that prints its page can be moved in as it is.
        return new Response($printed);
    }

    /** @param array<string, mixed> $data */
    private function render(string $view, array $data): string
    {
        $flash = Session::takeFlash();

        return $this->views->render($view, $data + ['errors' => $flash['errors'] ?? [], 'old' => $flash['old'] ?? [], 'notice' => $flash['notice'] ?? null, 'path' => $this->request->path]);
    }

    private function backToForm(InvalidInput $e): Response
    {
        if ($this->request->wantsJson() || $this->request->isJson()) {
            return Response::json(['message' => $e->getMessage(), 'errors' => $e->errors], 422);
        }
        $old = array_filter($this->request->body, fn ($v, $k) => is_scalar($v) && ! preg_match('/^_|passw|secret|card|cvv|pin$/i', (string) $k), ARRAY_FILTER_USE_BOTH);
        Session::flash('errors', $e->errors);
        Session::flash('old', $old);
        $from = parse_url($this->request->header('referer'));
        $host = strtolower(($from['host'] ?? '').(isset($from['port']) ? ':'.$from['port'] : ''));
        $path = ($from['path'] ?? '/').(isset($from['query']) ? '?'.$from['query'] : '');
        $back = $host !== '' && $host === strtolower($this->request->header('host')) && Response::isLocal($path) ? $path : $this->request->base.$this->request->path;

        return Response::redirect($back);
    }

    private function error(HttpException $e, ?\Throwable $cause = null): Response
    {
        $message = $this->config['debug'] && $cause ? $cause->getMessage() : $e->getMessage();
        if ($this->request->wantsJson()) {
            return new Response(Response::json(['message' => $message])->body, $e->status, $e->headers + ['Content-Type' => 'application/json; charset=utf-8']);
        }
        foreach (["errors/$e->status", 'errors/error'] as $view) {
            if ($cause === null && $this->views->exists($view)) {
                try {
                    return new Response($this->render($view, ['status' => $e->status, 'message' => $message]), $e->status, $e->headers);
                } catch (\Throwable $broken) {
                    error_log((string) $broken);
                }
            }
        }
        $where = $this->config['debug'] && $cause ? '<p>'.htmlspecialchars(str_replace($this->folder.'/', '', $cause->getFile()).', line '.$cause->getLine()).'</p>' : '';

        return new Response('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>'.$e->status.'</title><body style="font:18px/1.5 system-ui;max-width:36rem;margin:15vh auto;padding:0 1.5rem"><h1>'.$e->status.'</h1><p>'.htmlspecialchars($message).'</p>'.$where, $e->status, $e->headers);
    }

    private function isOldFile(string $path): bool
    {
        $path = rawurldecode($path);
        if (preg_match('~(^|/)\.(?!well-known(/|$))|\.\.|\0~', $path) || preg_match('~^/(site|vendor)(/|$)|^/composer\.(json|lock)$|^/sroute\.php$|\.(sqlite3?|db|sql|log|bak|old|ini|inc)$~i', $path)) {
            return false;
        }
        $file = $this->config['public'].$path;

        if (is_dir($file)) {
            $file = is_file("$file/index.php") ? "$file/index.php" : "$file/index.html";
        }

        // The file that is running right now isn't an old page, even when it's called index.php.
        return is_file($file) && realpath($file) !== realpath(get_included_files()[0]);
    }
}
