---
title: Install
description: Add Sroute to an existing PHP site without changing any old file.
---

You need PHP 8.1 or newer and [Composer](https://getcomposer.org). **Make a backup first, and try this on a copy of the site.**

In the folder of your old site, run:

```sh
composer require krag/sroute
vendor/bin/sroute init
```

`init` only adds files:

```
sroute.php            the list of new pages
.htaccess             sends new addresses to sroute.php (Apache)
site/config.php       settings and the database password
site/pages/hello.php  what a page does
site/views/hello.html how it looks
site/views/layout.html
```

If you already have a `.htaccess`, it isn't touched. `init` prints the lines to add.

## Try it

```sh
vendor/bin/sroute start
```

Open `http://localhost:8000/hello/you`. Then open one of your old pages. Both should work.

## Before you go online

- Add `site/config.php` to `.gitignore`. It holds passwords.
- Check that `https://your-site/site/config.php` is refused. See [Servers](/docs/servers/).
