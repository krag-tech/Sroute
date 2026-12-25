---
title: Reference
description: Every function and method in Sroute, on one page.
---

## Functions

Import what you need: `use function Krag\Sroute\{page, db};`

| Function | Does |
|---|---|
| `page($view, $data)` | Shows a view. `->share('name')`, `->status(201)` |
| `json($data, $status)` | Sends data |
| `redirect($to, elsewhere: false)` | Sends the visitor to another page |
| `stop($status, $message)` | Ends the page with an error |
| `input($name, $default)` | A value from the form or the address |
| `sent()` | True when a form was sent |
| `validate($rules)` | Checks the form and returns the listed fields |
| `notice($message)` | A message for the next page |
| `url($name, $values)` | The address of a named route |
| `db()` | The [database](/docs/database/) |
| `text($value)` | Cleans text in `.php` files |

## Site

| Method | Does |
|---|---|
| `get`, `post`, `put`, `patch`, `delete` | Adds an address |
| `form($path, $page)` | Adds GET and POST together |
| `guard($name, $check)` | Adds a check |
| `allow(...$addresses)` | Lets other websites read data |
| `$site->views->filter($name, $function)` | Adds a template filter |
| `run()` | Answers the visitor |

## Route

| Method | Does |
|---|---|
| `name($name)` | Names it for `url()` |
| `guard(...$names)` | Checks to pass first |
| `replaces(...$old)` | Old addresses to send here |
| `withoutToken()` | Turns off the form token |

## Command line

| Command | Does |
|---|---|
| `sroute init [folder]` | Adds Sroute to a site |
| `sroute scan [folder]` | Lists risky lines. `--json`, `--strict` |
| `sroute start [port]` | Runs the site on your computer |

## Only the router

```php
$router = new Krag\Sroute\Router;
$router->get('/product/{id:int}', 'anything');
[$route, $values] = $router->match('GET', '/product/5');
```

`match()` throws `HttpException` with status 404 or 405.
