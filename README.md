# Wishlet

A personal gift registry. Save anything from any store with a bookmarklet, group
items into events (birthday, Christmas, wedding), then share the group so guests
can reserve gifts without doubling up. Families can add children as real accounts
that sign in with a family code and a PIN instead of an email address.

Design inspiration: Elfster, with a bookmarklet-first workflow.

## Stack

- PHP 8, no framework — a route registry, PDO, and plain views
- MySQL 8 / MariaDB 10.4+
- HTMX for inline actions, Tailwind (prebuilt into `output.css`)
- PHPMailer for email, `vlucas/phpdotenv` for config

## Local setup

```bash
composer install                 # vendor/ is not committed
cp .env.example .env             # then fill in DB_PASS etc.
php bin/migrate.php              # applies migrations/ in order
```

Serve the project root with Apache and mod_rewrite. The dev setup assumes the
site answers at `http://wishlet.test` (hosts file → 127.0.0.1); any other host
works, the URLs are relative.

## Scripts

| Command | What it does |
|---|---|
| `php bin/migrate.php` | apply pending migrations (`--status`, `--baseline`) |
| `php bin/export.php` | production dump, self-checking (`--verify`, `--check=file.sql`, `--schema-only`) |
| `php bin/prune.php` | remove dev rows before a launch dump (dry-run unless `--apply`) |

## Layout

```
index.php                 front controller; every request enters here
app/routes/registry.php   the URL map — name, method, pattern, handler, auth
app/routes/               one file per endpoint
app/*.php                 helpers: auth, mail, share tokens, family, santa
views/                    templates
migrations/               numbered .sql, applied by bin/migrate.php
storage/mail_outbox/      rendered email in dev (never served — see .htaccess)
```

## Deploying

`Project_Brief.md` describes the product, `docs/DECISIONS.md` records why things
are the way they are and carries the pre-launch checklist. Two things bite first:

- set `MAIL_DRIVER=smtp` plus `MAIL_HOST` / `MAIL_USER` / `MAIL_PASS` / `MAIL_FROM`,
  or every invitation is silently written to `storage/mail_outbox/` instead of sent
- ship the database with `php bin/export.php --verify`, not a hand-ticked
  phpMyAdmin export — see the note in `docs/DECISIONS.md`

`.env` is dotenv syntax, not PHP: no trailing semicolons, no spaces around `=`,
no `export`. A malformed file returns a 500 and the server log names the line;
check it without the browser with `php -r 'require "db.php";'`.

Also confirm `display_errors=Off` on the server — with it on, any warning prints
a stack trace with absolute paths to the visitor.

There is no automated test suite yet; verification is done over HTTP against a
running instance.
