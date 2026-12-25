---
title: Upgrade from version 1
description: What changed between Sroute 1 and 2, and what to write instead.
---

Version 2 is a new start. It needs PHP 8.1.

| Version 1 | Version 2 |
|---|---|
| `new Router()` and `$router->load()` | `new Site(__DIR__)` and `return $site->run()` |
| `$router->get('/a', A::class, 'show')` | `$site->get('/a', [A::class, 'show'])` |
| `aliasMiddleware('auth', X::class)` | `$site->guard('auth', fn () => ...)` |
| `->middleware(['auth'])` | `->guard('auth')` |
| `$router->route('name')` gives a full address | `url('name')` gives the path |

## Fixed since version 1

- A misspelled middleware name was skipped, which left the page open to everyone.
- Dots and other signs in an address were read as patterns, so `/a.b` also matched `/aXb`.
- Values in an address weren't decoded, so `caf%C3%A9` stayed like that.
- HEAD requests failed.
- Full addresses were built from a header the visitor controls.
