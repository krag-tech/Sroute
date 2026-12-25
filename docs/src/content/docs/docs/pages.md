---
title: Pages
description: A page file decides what happens and which data the view gets.
---

A page is a PHP file in `site/pages`. It returns what the visitor should get.

```php
<?php
use function Krag\Sroute\{db, page};

return page('home', [
    'products' => db()->all('SELECT id, name FROM products ORDER BY name'),
]);
```

The names in the address become variables: `/product/{id}` gives you `$id`. Nothing else is set.

## What a page can return

| Return | The visitor gets |
|---|---|
| `page('view', $data)` | HTML from `site/views/view.html` |
| `json($data)` | Data |
| `redirect('/cart')` | Another page on this site |
| Text | That text |
| Nothing | Whatever the page printed |

`redirect()` refuses to leave your site, so a visitor can't use it to send people elsewhere. For a payment page, say so: `redirect($address, elsewhere: true)`.

## Ending early

```php
$order = db()->find('orders', $id) ?? stop(404);
stop(403, 'This order belongs to someone else.');
```

## Why the functions are imported

Old sites often have their own `page()` or `db()`. Sroute's functions live in `Krag\Sroute`, so the two never clash.
