---
title: Guards
description: Checks that run before a page opens, such as asking for a login.
---

A guard is a function with a name:

```php
$site->guard('login', fn () => isset($_SESSION['user']) ?: redirect('/login'));
$site->guard('admin', fn () => ($_SESSION['role'] ?? '') === 'admin');

$site->get('/account', 'account')->guard('login');
$site->get('/admin', 'admin/home')->guard('login', 'admin');
```

| Return | What happens |
|---|---|
| `true` or nothing | The page opens |
| `false` | 403, not allowed |
| `redirect(...)` | The visitor goes there |

They run in the order you write them.

:::note
If you misspell a guard's name, the whole site stops with an error until you fix it. Version 1 skipped unknown names, which left private pages open.
:::

## Sharing a login with old pages

Sroute uses PHP's normal session. If an old `login.php` sets `$_SESSION['user']`, new pages can see it, and the other way round. The session is started before a guard runs.
