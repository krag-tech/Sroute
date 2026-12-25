---
title: Database
description: Short database calls that keep visitors' values out of the SQL.
---

Put the connection in `site/config.php`:

```php
return [
    'database' => [
        'dsn' => 'mysql:host=localhost;dbname=shop;charset=utf8mb4',
        'user' => 'shop',
        'password' => '...',
    ],
];
```

It connects when a page first asks, so pages without data don't need it.

## Calls

```php
db()->find('products', $id);                     // one row by id, or null
db()->insert('products', ['name' => $name]);     // returns the new id
db()->update('products', $id, ['price' => 900]); // returns how many changed
db()->delete('products', $id);

db()->all('SELECT * FROM products WHERE price < ?', [$max]);
db()->one('SELECT * FROM users WHERE email = :email', ['email' => $email]);
db()->value('SELECT COUNT(*) FROM orders');
db()->run('UPDATE products SET stock = stock - 1 WHERE id = ?', [$id]);
```

Put `?` or `:name` where a value goes and pass the values separately. **Never join a value into the SQL text.** That's how most old sites are broken into.

## All or nothing

```php
db()->together(function ($db) use ($order, $items) {
    $id = $db->insert('orders', $order);
    foreach ($items as $item) {
        $db->insert('order_items', $item + ['order_id' => $id]);
    }
});
```

If anything fails, nothing is saved.

## Need more?

`db()->pdo()` gives you PHP's own PDO object.
