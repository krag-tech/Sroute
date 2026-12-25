---
title: Templates
description: HTML files that show data and nothing else. Text is cleaned for you.
---

Views are HTML files in `site/views`. No PHP runs inside them.

```html
{% layout 'layout' %}
<h1>{{ title }}</h1>
<ul>
{% for p in products %}
    <li>{{ p.name }}, Rs {{ p.price|number }}</li>
{% else %}
    <li>Nothing here yet.</li>
{% endfor %}
</ul>
```

## Everything you can write

| Write | Does |
|---|---|
| `{{ product.name }}` | Shows a value, cleaned |
| `{% if a and not b %} {% else %} {% endif %}` | Also `or`, `==`, `!=`, `<`, `>`, `<=`, `>=` and `( )` |
| `{% for x in list %} {% else %} {% endfor %}` | `loop.index`, `loop.first` and `loop.key` work inside |
| `{% include 'list' %}` | Adds another view, with the same data |
| `{% layout 'layout' %}` | Puts this page inside `{{ content }}` of another view |
| `{% csrf %}` | The hidden token every form needs |
| `{# note #}` | A note that isn't sent |

A value that doesn't exist shows nothing.

## Filters

| Filter | Example |
|---|---|
| `number` | `{{ price\|number }}` gives 2,400. `number(2)` adds decimals |
| `date` | `{{ sent\|date('j M Y') }}` |
| `default` | `{{ title\|default('My shop') }}` |
| `link` | `{{ '/product'\|link(p.id) }}` gives `/product/5`, also when the site is in a folder |
| `upper`, `lower`, `count`, `join(', ')` | |
| `raw` | Shows HTML without cleaning it. Only for HTML you wrote yourself |

Add your own in `sroute.php`:

```php
$site->views->filter('rupees', fn ($v) => 'Rs '.number_format($v));
```

## Always there

`errors`, `old`, `notice` and `path` exist in every view. See [Forms](/docs/forms/).

:::caution
Cleaning makes text safe in HTML and in quoted attributes. It doesn't make text safe inside `<script>` or `<style>`, and it doesn't check that a link a visitor typed starts with `https://`.
:::

The syntax is a small part of [Twig](https://twig.symfony.com)'s, so most views will move there with few changes if you outgrow Sroute.
