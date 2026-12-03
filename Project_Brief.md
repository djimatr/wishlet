# Wishlet — Project Brief

Wishlet is a personal gift registry. Save anything from any store with a
bookmarklet, organize items into event groups (Birthday, Christmas, Wedding,
Secret Santa…), then share a group with guests who can view the list and
reserve gifts — so nobody buys the same thing twice. Design inspiration:
Elfster, with a bookmarklet-first workflow.

## Current status (v0.8 — share/claim, Trash & Restore, Secret Santa complete)

**Saving items**

- Bookmarklet (built server-side in `views/home.php`) scrapes title, price
  (JSON-LD → meta → selectors → heuristic), and image from Amazon, eBay, etc.
- Multi-site affiliate tagging via `app/affiliate_config.php`
  (param-style and wrapper/deep-link styles, host-suffix matching, skip domains).
  Placeholder IDs during dev — real Amazon/eBay IDs land at production cutover.

**Organizing**

- Wishlet groups with event types from the `event_types` table (General pinned first).
- Item CRUD: edit name/price/group inline on the group page; soft delete everywhere
  (`deleted_at`); group delete requires relocating live items (another group or Unassigned).
- Unassigned inbox for items without a group.
- `/trash` lists soft-deleted items and groups with Restore. An item whose group
  was deleted too returns to Unassigned; restoring a group leaves its former
  items where they were moved. The nav carries a live count badge.

**Sharing & claims**

- Owner shares a stable `/w/{token}` link per group. The token is NOT a column on
  `wishlets` — it lives in `wishlet_invites` as a 32-hex row with `email IS NULL`
  and `status` in (pending/accepted); `wishlet_view.php` creates it lazily so the
  link stays stable, and "rotate" revokes it (`status='revoked'`) so the next page
  load mints a fresh one. The same table also holds emailed invitations (rows that
  do carry an email), which is why rotate filters on `email IS NULL`.
- Public read-only view for guests; claims require login (atomic, race-safe,
  owner-blocked). Reserved items show claimer names to the owner.
- Guests see "Gifts You're Giving" on their dashboard with View List + Undo.
- Share modal invites by email — one field per address, "+ Add another" up to 10 per
  send — and lists every invitation with its funnel state: `sent` → `opened` (with
  the date), plus `N reserved` once they claim something. If an invitation was
  forwarded, the opener's address is shown next to the date.
- `?next=` return-to threading through login → register → verify.

**Secret Santa**

- Organizer page per group (`/wishlist/{id}/santa`) chooses mutual exclusions and
  runs a constraint-aware draw: one continuous circle, no self-draw, no excluded
  pair. Participants are the owner plus signed-in invitees who accepted.
- Each giver gets only their own assignment, by email and on `/santa`, with a
  link to the group's wish list and an "Email me again" button. The organizer
  sees draw status (count and notified count) but never the full mapping.
- Redraw replaces the whole assignment set and re-emails everyone; an impossible
  exclusion set reports the problem and leaves the previous draw intact.

**Accounts**

- Email registration + verification (`/verify`, token cleared on use),
  Google OAuth scaffolding present. Friendly HTMX error messages everywhere.

**Email (partially wired)**

- `app/mail_config.php` driver switch: `log` on dev (HTML files into
  `storage/mail_outbox/`), `smtp` on prod via the host's relay (`MAIL_HOST`).
- Single `send_mail()` API in `app/mailer.php`. All three wired: verification
  (register → email → `/verify`, `?next=` carried through to login), claim
  notification, and invitations from the Share modal. An invite flips to
  `accepted` (with `accepted_at`) on the first signed-in view — any account, not
  just the invited address; anonymous views and public links never count, which
  keeps mail scanners from faking the funnel.

## Tech stack

PHP 8 (no framework), MySQL/MariaDB, Tailwind (CDN), htmx 2.0.4,
Composer (PHPMailer planned). Front controller + route registry +
per-route handlers. No build step. MIT licensed.

## Repo layout

- `index.php` — dispatcher only (~60 lines)
- `app/routes/registry.php` — ALL routes (name => [method, pattern, handler, auth])
- `app/routes/*.php` — one handler per route
- `app/helpers.php` — `routes()`, `url()`, `view()`, affiliate helpers
- `app/affiliate_config.php` — per-store affiliate rules
- `app/middleware.php` — `requireAuth()` / `requireGuest()`
- `db.php` — PDO factory (env-based credentials)
- `migrations/*.sql` — schema changes, applied by `php bin/migrate.php`
- `bin/migrate.php` — migration runner (`--status`, `--baseline`; CLI only)
- `views/` — page views + `partials/`
- `docs/DECISIONS.md` — conventions & rationale (READ THIS before changing architecture)

## Roadmap

1. **Email layer** — done: driver switch, verification, claim notification,
   invitations.
2. **Trash & Restore UI** — done: `/trash` page, CSRF-protected restore for items
   and groups, nav count badge. (Next up: Secret Santa draw engine.)
3. **Secret Santa draw engine** — done: mutual exclusions, no self-draw, single
   circular assignment, private notifications, and redraw. (Next up: production
   hardening & deploy.)
4. Production hardening & deploy: swap in the real affiliate IDs (deliberately
   deferred until the dev build is signed off), prune dev/test rows, ship the whole
   database as a dump (migrations are dev-time bookkeeping only), then clear the
   Hygiene backlog in DECISIONS.md.

## Environments

- Dev: XAMPP @ `http://wishlet.test` (cannot send mail — log driver writes
  emails to `storage/mail_outbox/`).
- Prod: Linux host; PHPMailer over the host's SMTP relay; repo flips private.
