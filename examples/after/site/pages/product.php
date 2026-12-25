<?php

use function Krag\Sroute\{db, page, stop};

$product = db()->find('products', $id) ?? stop(404);

return page('product', ['title' => $product['name'], 'product' => $product])->share('product');
