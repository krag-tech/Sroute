---
title: What Sroute is
description: Sroute sits on top of an old PHP site so you can tidy it one page at a time, while the old pages keep working.
---

Many PHP sites grew one file at a time. `product.php` connects to the database, builds a query, prints the page and handles a form, all together. They work, but every change is risky.

Moving such a site to a framework usually means rebuilding all of it before anyone sees a result. Sroute takes the slower, safer road:

1. **Install it.** Your old pages still open at their old addresses.
2. **Convert one page.** What it does goes in one file, how it looks goes in another.
3. **Delete the old file.** Visitors and search engines are sent to the new address.
4. **Repeat when you have time.** You can stop halfway. Both kinds of page share the same login.

## What you get

- Clean addresses, such as `/product/5`
- Templates that clean text before showing it
- Database calls that keep values out of the SQL
- Forms with checks, messages and protection against forged requests
- Page data as JSON, for a separate frontend or a mobile app
- A scanner that lists risky lines in the old files

It needs PHP 8.1 or newer and has no other packages.

## When to use something else

Choose Laravel or Symfony for a new, large application, or when you need queues, scheduled jobs, or a full database layer. Sroute leaves those out on purpose.
