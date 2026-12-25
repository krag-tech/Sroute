---
title: Forms
description: Show a form, check it, go back with messages, and block forged requests.
---

One page can show a form and receive it:

```php
// sroute.php
$site->form('/contact', 'contact');
```

```php
<?php
// site/pages/contact.php
use function Krag\Sroute\{db, notice, page, redirect, sent, validate};

if (sent()) {
    db()->insert('messages', validate([
        'name' => 'required|max:80',
        'email' => 'required|email',
        'message' => 'required|min:10|max:2000',
    ]));
    notice('Thank you. We will write back soon.');

    return redirect('/contact');
}

return page('contact');
```

```html
<form method="post">
    {% csrf %}
    <label>Name <input name="name" value="{{ old.name }}"></label>
    {% if errors.name %}<em>{{ errors.name }}</em>{% endif %}
    <button>Send</button>
</form>
```

If a check fails, the visitor goes back to the form. `errors` holds the messages and `old` holds what they typed. Fields with names like `password` or `card` are never kept.

`validate()` returns only the fields you listed, so extra fields can't slip into the database.

## Checks

`required`, `email`, `int`, `number`, `date` (2026-01-31), `bool` (a checkbox), `min:3`, `max:80` and `in:small,large`. For numbers, `min` and `max` compare the value. For text, they count letters.

## The token

Every form needs `{% csrf %}`. It stops another website from sending the form in a visitor's name. Without it, Sroute answers 419.

- From JavaScript, send JSON, or send the token in an `X-CSRF-Token` header.
- For a payment service that calls your site, use `->withoutToken()` and check its signature yourself.

## Other methods

```html
<form method="post"><input type="hidden" name="_method" value="DELETE">{% csrf %}...</form>
```
