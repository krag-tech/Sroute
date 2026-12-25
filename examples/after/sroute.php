<?php

require __DIR__.'/../../vendor/autoload.php'; // in your site: __DIR__.'/vendor/autoload.php'

use function Krag\Sroute\redirect;

$site = new Krag\Sroute\Site(__DIR__);

$site->guard('login', fn () => isset($_SESSION['user']) ?: redirect('/login.php'));

$site->get('/', 'home')->replaces('/index.php');
$site->get('/product/{id:int}', 'product')->name('product')->replaces('/product.php');
$site->get('/search', 'search')->replaces('/search.php');
$site->form('/contact', 'contact')->replaces('/contact.php');

return $site->run();
