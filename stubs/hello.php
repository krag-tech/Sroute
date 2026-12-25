<?php

use function Krag\Sroute\page;

// $name comes from the address: /hello/Nimal
return page('hello', ['name' => $name]);
