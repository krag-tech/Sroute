---
title: Convert your first page
description: Turn a messy product.php into a tidy page, step by step, without breaking its old address.
---

Here is a real old page. It works, but anyone can change the query by typing in the address bar.

```php
<?php
// product.php
include "db.php";
$id = $_GET['id'];
$result = $conn->query("SELECT * FROM products WHERE id = $id");
$row = $result->fetch();
include "header.php";
?>
<h1><?php echo $row['name']; ?></h1>
<b>Rs <?php echo $row['price']; ?></b>
<?php include "footer.php"; ?>
```

## 1. Write what the page does

```php
<?php
// site/pages/product.php
use function Krag\Sroute\{db, page, stop};

$product = db()->find('products', $id) ?? stop(404);

return page('product', ['title' => $product['name'], 'product' => $product]);
```

`$id` comes from the address. `find()` never puts it inside the SQL text.

## 2. Write how it looks

```html
{% layout 'layout' %}
<h1>{{ product.name }}</h1>
<p>Rs {{ product.price|number }}</p>
```

Save it as `site/views/product.html`. Everything in `{{ }}` is cleaned before it's shown.

## 3. Give it an address

```php
// sroute.php
$site->get('/product/{id:int}', 'product')->replaces('/product.php');
```

## 4. Delete the old file

Delete `product.php`. Until you do, your web server keeps showing the old page.

`/product.php?id=5` now moves to `/product/5` with a permanent redirect, so old links and search results still work.

## A smaller first step

You can also move an old file into `site/pages` as it is. Pages that print with `echo` still work there. You get the clean address now and can split the design later.

The [examples folder](https://github.com/krag-tech/Sroute/tree/master/examples) has a whole shop, before and after.
