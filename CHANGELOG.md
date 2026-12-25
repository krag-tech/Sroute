# Changes

## 2.1.0

- Added: the checks `date` and `bool`, `$site->setting()` and a `public` folder setting.
- Added: works when a `.htaccess` sends visitors into a `/public` folder.

## 2.0.0

A new start. See the [upgrade guide](https://sroute.krag.lk/docs/upgrade/).

- Added: templates, database calls, forms, guards, JSON from pages, redirects from old addresses, `sroute init`, `sroute scan` and `sroute start`.
- Fixed: a misspelled middleware name was skipped, which left the page open.
- Fixed: signs such as `.` in an address were read as patterns.
- Fixed: values in an address weren't decoded, and HEAD requests failed.
- Changed: needs PHP 8.1.

## 1.0.0

First version: a small router.
