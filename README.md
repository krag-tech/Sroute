# Sroute

[![The Sroute website](.github/cover.webp)](https://sroute.krag.lk)

**Tidy an old PHP site one page at a time.**

Add Sroute to a messy PHP site and convert it page by page. Old pages keep working at their old addresses until you replace them. It needs PHP 8.1 and has no other packages.

[Documentation](https://sroute.krag.lk/docs/) · [Convert your first page](https://sroute.krag.lk/docs/convert-a-page/)

```sh
composer require krag/sroute
vendor/bin/sroute scan    # lists risky lines in the old files, changes nothing
vendor/bin/sroute init    # adds Sroute next to them
```

## What a converted page looks like

```php
// sroute.php
$site->get('/product/{id:int}', 'product')->replaces('/product.php');
```

```php
// site/pages/product.php: what it does
use function Krag\Sroute\{db, page, stop};

$product = db()->find('products', $id) ?? stop(404);

return page('product', ['product' => $product])->share('product');
```

```html
<!-- site/views/product.html: how it looks -->
{% layout 'layout' %}
<h1>{{ product.name }}</h1>
```

Delete `product.php`, and `/product.php?id=5` moves to `/product/5` by itself. An app that asks for JSON gets the data that `share()` lists.

## Included

- Clean addresses, and redirects from old ones
- Templates that clean text before showing it
- Database calls that keep values out of the SQL
- Forms with checks, messages and a token against forged requests
- Guards for private pages
- JSON from the same pages, for a separate frontend
- A scanner for old PHP files

Starting a large application from nothing? Use Laravel or Symfony instead.

## Try the sample shop

[`examples`](examples) has the same shop before and after converting it. The "before" folder has real security holes, so keep it on your own computer.

## Work on Sroute

```sh
composer install
composer test
```

The website is in `docs`. Please report security problems [privately](SECURITY.md).

MIT licence. Made by [KRAG](https://krag.lk).
