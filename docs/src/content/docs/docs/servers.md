---
title: Servers
description: Set up Apache or nginx so old files work and private files stay private.
---

## Apache

`init` adds a `.htaccess`. It needs `mod_rewrite` and `AllowOverride All`, which most shared hosting has.

## nginx

```nginx
index index.php index.html sroute.php;

location ~ /\.(?!well-known/) { return 404; }
location ~* ^/(site|vendor)(/|$) { return 404; }
location ~* ^/composer\.(json|lock)$ { return 404; }
location ~* \.(sqlite3?|db|sql|log|bak|old|ini|inc)$ { return 404; }

location / { try_files $uri $uri/ /sroute.php?$query_string; }

location ~ \.php$ {
    try_files $uri /sroute.php?$query_string;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php-fpm.sock;
}
```

Keep this order: nginx uses the first pattern that matches. Change the last line to match your PHP.

## Check it

Open these on the live site. Each must be refused:

```
/site/config.php
/vendor/autoload.php
/composer.json
```

## In a folder

Sroute works out its own folder, so `example.com/shop/` needs no setting. Use the `link` filter in views.

The home page is special: while the old `index.php` exists, it answers `/`. Delete it when you convert the home page.
