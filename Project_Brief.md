# Wishlet — Project Brief

Wishlet is a personal gift registry. Save anything from any store with a
bookmarklet, organize items into event groups (Birthday, Christmas, Wedding,
Secret Santa…), then share a group with guests who can view the list and
reserve gifts — so nobody buys the same thing twice. Design inspiration:
Elfster, with a bookmarklet-first workflow.

## Current status (v0.10 — share/claim, Trash & Restore, Secret Santa, Family circle, hardened for launch)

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
  runs a constraint-aware draw: no self-draw, no excluded pair, and one continuous
  circle wherever the rules allow it. Participants are the owner, signed-in
  invitees who accepted, and any family member the organizer ticks under **Who's
  playing?** — a child has no address to accept an invite with, so that tick is the
  only way in. Changing the list never alters a draw that already ran.
- **Quick rules** bulk-add the exclusions that are tedious to tick: *children never
  draw adults* (derived from `account_type`) and *clear all rules*. Some rule sets
  cannot form one circle — children and adults become separate blocks — so the draw
  falls back to several circles and the flash says so.
- The redraw form can **avoid the previous draw's matches**. That constraint is
  merged in for one draw and never saved as a rule, so a small group does not
  slowly exclude itself into impossibility.
- Each giver gets only their own assignment, by email and on `/santa`, with a
  link to the group's wish list and an "Email me again" button. A child has no
  address, so there is nothing to send — their assignment is already waiting when
  they sign in, it counts as notified, and the resend button is hidden. The
  organizer sees draw status (count and notified count) but never the full mapping.
- Redraw replaces the whole assignment set and re-emails everyone; an impossible
  exclusion set reports the problem and leaves the previous draw intact.

**Accounts**

- Email registration + verification (`/verify`, token cleared on use),
  Google OAuth scaffolding present. Friendly HTMX error messages everywhere.

**Family circle**

- A parent creates a circle at `/family` and gets an 8-character join code
  (alphabet excludes I/O/0/1 so it can be read off a card). Anyone is added by
  first name plus a 4–6 digit PIN — no email, no password, nothing to verify.
- The circle is not child-only. A grandparent, an aunt, an uncle who never checks
  his inbox is the same case as a seven-year-old: a real `users` row with `email`
  NULL and a PIN, so lists, items, claims, Trash, sharing and Secret Santa all
  work with no special case. `family_members.role` is parent | adult | child and
  is a **label**, not a permission — only the owner manages the roster.
- `account_type` follows the role, which is what keeps two things honest without
  them knowing families exist: `person_labels()` disambiguates an adult member as
  "(adult)", and the Secret Santa "children never draw adults" preset counts them
  as an adult.
- Sign-in at `/family/signin` is two POSTs, so the code never enters a URL:
  family code → tap your name → PIN. Five wrong PINs lock that membership for 15
  minutes; the owner setting a new PIN clears the lock.
- The family page lists every member's groups. Your own open in the owner view;
  everyone else's open through that group's share token, which is also where a
  signed-in family member can reserve a gift (the owner never sees who claimed).
- The owner can rename a member, relabel them adult/child, and reset their PIN
  inline. Nothing is ever emailed to a PIN account — `santa_email_assignment()`
  refuses an empty recipient, and the draw counts them as notified because the
  assignment is already on `/santa`.
- Duplicate names are allowed (a son named after his father) but warned about at
  creation; anywhere a name is the only identifier — the sign-in picker, a Secret
  Santa assignment — labels escalate until unique (`person_labels()`).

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
- `app/family.php` — family circles: join codes, PIN accounts, role labels, PIN checks
- `app/share.php` — the one place a group's public share token is minted
- `app/santa.php` — participant discovery + the draw algorithm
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
   circular assignment, private notifications, and redraw.
4. **Family circle** — done: owner-managed PIN accounts with a family code, for
   children and for adults without a usable email, plus a shared view of
   everyone's lists.
5. Production hardening — mostly done: legacy demo catalog removed (`products` and
   `wishlist` dropped in migration 005, along with their feed on the dashboard and
   the saved-items page, plus the dead scaffold files), duplicate `users.email`
   index dropped, `.htaccess` now refuses `app/`, `bin/`, `migrations/`,
   `storage/`, `vendor/` and `composer.*` by URL, and dev rows are gone
   (`php bin/prune.php --apply`). **Still open:** rotate the placeholder
   `yourtag-20` affiliate tag, flip the repo private, then ship the database with
   `php bin/export.php --verify` — it dumps every table with foreign keys disabled
   and proves the file imports into a scratch DB before you upload it (migrations
   are dev-time bookkeeping only).

## Environments

- Dev: XAMPP @ `http://wishlet.test` (cannot send mail — log driver writes
  emails to `storage/mail_outbox/`).
- Prod: Linux host; PHPMailer over the host's SMTP relay; repo flips private.
