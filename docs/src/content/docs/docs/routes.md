---
title: Addresses
description: Match clean addresses to pages, name them, and send old addresses to new ones.
---

Addresses are listed in `sroute.php`:

```php
$site->get('/', 'home');                      // site/pages/home.php
$site->get('/product/{id:int}', 'product');   // $id is a number
$site->form('/contact', 'contact');           // shows a form and receives it
$site->delete('/api/item/{id:int}', 'api/remove');
```

There is also `post`, `put` and `patch`. The first address that matches wins.

## Parts that change

| Write | Matches |
|---|---|
| `{name}` | Anything up to the next `/` |
| `{id:int}` | Digits |
| `{title:slug}` | `clay-teapot` |
| `{file:any}` | Anything, including `/` |

## What can answer

```php
$site->get('/a', 'about');                          // a file in site/pages
$site->get('/b', fn () => 'Hello');                 // a function
$site->get('/c/{id}', [ProductController::class, 'show']);
$site->get('/d/{id}', 'ProductController@show');
```

## Names

```php
$site->get('/product/{id:int}', 'product')->name('product');

url('product', ['id' => 5]);              // /product/5
url('product', ['id' => 5, 'tab' => 2]);  // /product/5?tab=2
```

## Old addresses

```php
$site->get('/product/{id:int}', 'product')->replaces('/product.php');
```

`/product.php?id=5` moves to `/product/5`. If the old name was different, show where it was:

```php
->replaces('/item.php?pid={id}')
```
