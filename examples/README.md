# The same small shop, before and after

`before` is messy on purpose, the way many old PHP sites are. **It has real security holes. Run it only on your own computer and never put it online.**

`after` is the same shop with four of its seven pages converted. The login, admin and about pages are still the old files, and still work.

    composer install
    php examples/make-database.php

    php bin/sroute scan examples/before
    php -S localhost:8001 -t examples/before
    cd examples/after && php -S localhost:8002 sroute.php
