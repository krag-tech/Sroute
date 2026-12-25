<?php

use function Krag\Sroute\{db, input, page};

$words = is_string(input('q')) ? trim(input('q')) : '';

return page('search', [
    'title' => 'Search',
    'words' => $words,
    'products' => $words === '' ? [] : db()->all('SELECT id, name, price FROM products WHERE name LIKE ?', ["%$words%"]),
])->share('products');
