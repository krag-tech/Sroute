---
title: Scan the old files
description: List every old PHP file with its risky lines, worst first. The scan reads code and never runs it.
---

```sh
vendor/bin/sroute scan
```

```
product.php  12 lines
  danger  line 4    What a visitor types goes straight into a database query (SQL injection)
  fix     line 8    Text from the database is printed without cleaning it. It may have come from a visitor
  tidy    line 1    Database work and page design are in the same file
```

| Word | Meaning |
|---|---|
| `danger` | A visitor may be able to attack the site through this line |
| `fix` | Unsafe habit, or something modern PHP no longer supports |
| `tidy` | Works, but hard to change |

The file at the top has the most to gain, so convert it first.

## Options

```sh
vendor/bin/sroute scan path/to/folder
vendor/bin/sroute scan --json      # for other tools
vendor/bin/sroute scan --strict    # fails when there is any danger, for CI
```

:::caution
The scan looks for patterns. It can miss problems, and it can warn about code that is fine. A clean result doesn't prove that a site is safe.
:::
