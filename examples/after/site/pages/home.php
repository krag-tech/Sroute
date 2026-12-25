<?php

use function Krag\Sroute\{db, page};

return page('home', [
    'products' => db()->all('SELECT id, name, price FROM products ORDER BY name'),
])->share('products');
