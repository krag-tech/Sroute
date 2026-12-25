---
title: Security
description: What Sroute protects by default, and what is still up to you.
---

## On by default

| Attack | What stops it |
|---|---|
| SQL injection | Values are sent apart from the SQL. Table and column names are checked |
| Script injection (XSS) | Templates clean every value |
| Forged forms (CSRF) | Every form needs a token |
| Redirect tricks | `redirect()` stays on your site |
| Reading private files | `site` and `vendor` are blocked, and page names can't leave their folder |
| Open private pages | An unknown guard stops the site instead of being skipped |
| Leaking details | Visitors never see error messages from your code |

## Still up to you

- **Old pages stay as unsafe as they were** until you convert them. One unsafe old page can put the whole site at risk, so start with what the [scan](/docs/scan/) calls danger.
- Sroute has no login system and no limit on login attempts.
- Store passwords with `password_hash()` and check them with `password_verify()`.
- After a login, call `session_regenerate_id(true)`.
- Check that a visitor may see a record, not only that it exists.
- Check uploaded files yourself.

## Report a problem

Please don't open a public issue for a security problem. Email info@krag.lk.
