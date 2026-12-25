<?php

require __DIR__.'/vendor/autoload.php';

$site = new Krag\Sroute\Site(__DIR__);

// Your old pages still work. Add new ones here, one at a time.
$site->get('/hello/{name}', 'hello');

// When a new page takes over an old one, say so, then delete the old file:
// $site->get('/product/{id:int}', 'product')->replaces('/product.php');

return $site->run();
