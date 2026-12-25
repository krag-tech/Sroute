---
title: Settings and errors
description: The few settings Sroute has, and how to design your error pages.
---

`site/config.php` returns a list:

| Name | Meaning |
|---|---|
| `debug` | `true` shows what went wrong. Only for your own computer |
| `database` | `dsn`, `user` and `password` |
| `public` | The folder visitors can open, when it isn't the site's own folder |

Your own settings can live there too. Read them with `$site->setting('name')`.

To keep passwords out of files, read them from the server: `'password' => getenv('DB_PASSWORD')`.

You can also pass settings in `sroute.php`, which win over the file:

```php
$site = new Krag\Sroute\Site(__DIR__, ['debug' => true]);
```

## Error pages

Add `site/views/errors/404.html`, or `errors/error.html` for all of them. They get `status` and `message`.

Mistakes in your code are written to PHP's error log. Visitors only see "Something went wrong here."
