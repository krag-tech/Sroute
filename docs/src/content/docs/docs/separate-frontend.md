---
title: Separate the frontend
description: Let React, Astro or a mobile app use the data from the same pages.
---

A page already keeps its data apart from its design. Add `share()` and apps can ask for the data alone:

```php
return page('product', [
    'product' => $product,
    'cost' => $cost,
])->share('product');
```

A browser gets HTML. An app that sends `Accept: application/json` gets this:

```json
{ "product": { "id": 5, "name": "Clay teapot", "price": 2400 } }
```

`cost` isn't on the list, so it's never sent. Check the columns too: `share('user')` would send every column you selected, including a password.

## An app on another address

Browsers block other websites unless you allow them by name:

```php
$site->allow('https://app.example.com');
```

```js
const res = await fetch('https://shop.example.com/product/5', {
  headers: { Accept: 'application/json' },
  credentials: 'include',
});
```

`allow()` takes full addresses only. There is no "allow everyone".

## Sending data back

Send JSON. `input()` and `validate()` read it like a form, and mistakes come back as status 422:

```json
{ "message": "Some fields need another look.", "errors": { "email": "Email is needed." } }
```

## A way to move slowly

1. Convert the PHP pages and keep the HTML views.
2. Add `share()` where the new frontend needs data.
3. Replace one view at a time in the new frontend.
