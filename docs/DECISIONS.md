# DECISIONS — Wishlet Conventions & Rationale
> This file documents WHY things are the way they are.
> The code documents WHAT: routes live in `app/routes/registry.php`,
> the schema lives in the database. Never duplicate those here —
> when this file and the code disagree, the code wins and this file is stale.
## Routing
**Decision:** Front controller (`index.php`) + route registry (`app/routes/registry.php`)
+ one handler file per route in `app/routes/`. No regex `case` labels, no switch.
**Why:** The original switch grew three routing styles (pre-switch if-block, literal
cases, regex cases with side-effect `$matches`). Unfindable by grep, order-sensitive,
and produced a dead unreachable case. The registry makes every route one line,
findable by name AND path, with method-checking as data.
**Rules that follow:**
- Registry handler paths are PROJECT-ROOT-RELATIVE (dispatcher requires from `index.php`),
even though the registry file itself lives in `app/routes/`. Verified with:
`php -r "$r = require 'app/routes/registry.php'; foreach ($r as $n => [,,$h,]) { if (!file_exists($h)) echo \"MISSING: $n -> $h\n\"; }"`
- Placeholder grammar: `{id}` compiles to numeric capture `\d+`;
`{token:[a-f0-9]+}` (custom capture) is required for any non-numeric param.
A bare `{token}` would silently 404 every request.
- `url()` substitutes BOTH forms and THROWS on any leftover placeholder —
half-built URLs were a real bug twice; the guard turns them into exact diagnoses.
- Auth is data: the registry's `auth` column ('user'/'guest'/null) drives the
dispatcher. Handlers must NOT re-call `requireAuth()`.
- **Internal links go through `url()`**, never a guessed filename. The dashboard
route is `/`; a hard-coded `/index` on the Unassigned page 404'd on the "Back to
Dashboard" link. Dead `$baseUrl`/`$targetUrl` variables in `dashboard.php` that
still built `/index` were removed too.
- **Method lists must match what the handler actually accepts.** `quick_save.php`
has always handled both GET (pre-fill from the bookmarklet) and POST (the form
posts back to the same URL), but the registry declared only `GET`. The dashboard
worked, so it escaped notice; using the bookmarklet produced a bare **405** on
Save. Registry is now `GET|POST`. When adding a route, check the handler for a
`REQUEST_METHOD` branch before writing the method column — the dispatcher trusts
the registry, not the handler.
## Handlers
- In scope: `$pdo`, `$routeParams` (named captures), `$scriptDir`, `$method`, session.
- Full-page responses: `require view('...');` then end (plain `return`).
- HTMX fragment responses: `echo` + `exit;`
- Dual-mode endpoints (used by both HTMX and plain forms) branch on
`$_SERVER['HTTP_HX_REQUEST']`: HTMX gets OOB fragments, plain POSTs get a
`Location:` redirect. See `item_delete.php`, `wishlet_delete.php`, `wishlet_store.php`.
## Data — soft delete discipline
**Decision:** `deleted_at DATETIME NULL` on `wishlist_items` AND `wishlets`.
NULL = alive. Hard DELETE is reserved for purge jobs (none yet).
**Why:** Scraped data (URL, price, image) is the asset — recovering it by hand is
the expensive path. Registries are seasonal; archive beats destroy. Deletes are
one-click icons; misclicks are certain.
**Rule:** Every SELECT on these tables carries `AND deleted_at IS NULL`.
In JOINs, QUALIFY the alias (`wi.deleted_at IS NULL`, `w.deleted_at IS NULL`) —
once both tables had the column, an unqualified one was an SQL "ambiguous column" error.
Grep check: `grep -n "FROM wishlist_items\|FROM wishlets" app/routes/*.php`
(every SELECT hit filtered; only INSERTs and the soft-delete UPDATEs unfiltered).
**Group deletion invariant:** a group can only be deleted if its live items are
relocated first (to another owned group via `move_to`, or to Unassigned via empty
`move_to`). No orphans, ever. Items are never deleted with their group.
## Schema changes
The schema lives in the database, but changes now ship as files:
`migrations/NNN_description.sql`, applied in filename order by
`php bin/migrate.php` (state in `schema_migrations`). Why files: the accepted_at
column existed only in one developer's DB for a while — invisible to anyone reading
the repo, and easy to forget when setting up a second machine.
**This is dev-time bookkeeping, not a deploy mechanism.** Launch ships the whole
database as a dump, which carries `schema_migrations` with every file already
recorded — so production never replays history and `--baseline` should not be needed.

**Dumps come from `php bin/export.php`, never from phpMyAdmin's table list.** The
phpMyAdmin export dialog writes only the tables you tick and puts foreign keys at
the end of the file, so a partial selection fails on import with
`Alter table 'wishlist_items' ... Referenced table 'wishlet'.'wishlets' not found
in the data dictionary`. That is not an ordering problem and re-importing cannot
fix it — `wishlets` is simply absent from the file. `bin/export.php` dumps every
table with `--single-transaction` (the app user has no `LOCK TABLES` privilege,
which is what made `mysqldump` fail outright) and `FOREIGN_KEY_CHECKS=0`, then
re-reads the finished file and **refuses to write it** if any live table or FK
target is missing. `--verify` imports the result into a scratch database, compares
every table's row count and the FK count, and drops it; `--check <file>` audits a
dump somebody else produced without changing anything. Output goes to
`storage/export/`, which is gitignored because dumps carry password hashes.
DDL needs rights the app user deliberately lacks — the runner reads
MIGRATE_DB_USER / MIGRATE_DB_PASS from .env (root on XAMPP).
- `--status` lists applied vs pending; `--baseline` marks existing files applied
WITHOUT running them (escape hatch for a DB that predates the system, or one whose
change was applied by hand).
- Not transactional, on purpose: MySQL commits DDL implicitly, so a transaction
would only look safe. Each file is recorded after it succeeds; a failure stops the
run and leaves earlier files applied.
- The runner is CLI-only and answers 404 over HTTP, because it sits under the webroot.
- `migrations/` and `bin/` each carry a deny-all `.htaccess`. The root rewrite passes
real files straight through, so without it the .sql files were readable over HTTP.
## Security patterns
- **Ownership:** `user_id` in the WHERE clause of every read/write, including
ownership checks on *target* groups (assign/update/delete destinations) —
403/404 on foreign IDs.
- **Open-redirect guard:** the `?next=` thread (login/register/verify) only ever
accepts `^/w/[a-f0-9]{32}$` — a shared-list path on our own domain. Never
relax this to "any path starting with /".
- **Claims:** atomic (`UPDATE ... WHERE claimed_by IS NULL` + `rowCount()` check)
→ double-reserve races get 409. Owners cannot claim on their own lists.

Claims bind to real user IDs; anonymous writes are refused.
- **Secret Santa:** participants are the owner plus invitees with a signed-in
  accepted invite (`invited_user_id IS NOT NULL`), plus anyone the organizer ticks
  under "Who's playing?" (`santa_extra_players`). The extra list is ADDITIVE, not
  a replacement roster: owner and accepted invitees stay implicit so a later
  acceptance still joins the next draw without re-saving a selection. It exists
  because a family member can never accept an email invite, and it is filtered
  server-side against the organizer's own circle — a tampered POST can only add
  someone they could have ticked anyway. Exclusions are mutual — the UI
  ticks one pair, the handler writes both directions — and the draw prefers a
  single cycle (`santa_draw()` returns a permutation whose one loop covers
  everyone). **One circle is preferred, not enforced:** "children never draw
  adults" splits the group into two blocks, and a cycle through both would have to
  alternate perfectly, which almost never balances. When the single-circle search
  fails, `santa_draw()` falls back to any valid derangement and
  `santa_is_single_cycle()` lets the caller say "drawn as separate circles" in the
  flash. Separate circles beat no draw at all.
  Assignments are private: organizer sees counts only; each giver gets an email
  and a `/santa` page showing just their own recipient. Redraw deletes and replaces
  the whole draw, then re-emails everyone. An impossible constraint set flashes an
  error and leaves the previous draw untouched.
  **Presets only derive what the data actually knows.** "Children never draw
  adults" comes from `account_type`. There is no couples preset because nothing in
  the schema records a couple, and inferring one from a shared surname would
  silently produce wrong draws — worse than making the organizer tick it.
  **"Avoid last draw" is transient:** the previous mapping is merged into the
  exclusion map for one draw and never written to `santa_exclusions`. Persisted,
  it would accumulate year after year until a small group had no legal pairs left.
  **No-email givers are not failures:** a child has no address, so `santa_notify()`
  marks the row delivered, counts it separately, and the flash says "N will see it
  on their Santa page" instead of reporting a broken email. The resend button is
  hidden for them.
- **Family circle (accounts without email):** a member is a real `users` row with
  `email NULL`, `password_hash NULL` and a `pin_hash`. Real accounts, not
  sub-profiles, because every feature keys off `users.id` — wishlets, items,
  claims, santa assignments. A sub-profile table would have meant a second user-id
  space and a special case in every query.
  - **Not just children.** `family_members.role` is parent | adult | child and is
    a label, not a permission — only the owner manages the roster. An uncle or a
    grandparent has exactly the same problem as a seven-year-old: no address worth
    using, and a password they will not remember. The same card solves both, so
    limiting the circle to children was a naming failure, not a technical one.
    `users.account_type` follows the role, which keeps the rest of the app honest
    for free: `person_labels()` disambiguates an adult member as "(adult)", and the
    Secret Santa "children never draw adults" preset counts them as an adult
    without knowing families exist. Relabelling updates both columns together — a
    badge that disagrees with the draw rule is worse than either on its own.
  - **Sign-in is three facts, two POSTs:** the join code says which family, the
    roster picker says which person, the PIN proves it. The picker lists everyone
    who is not the owner; it used to filter `role='child'`, which silently hid
    every adult who joined the same way. Both steps POST so the code never lands
    in a URL, history, referrer or access log. `requireGuest()` guards the page,
    so a signed-in user cannot reach it (and a child cannot switch to a sibling
    without signing out).
  - **Join code:** 8 characters over `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` — I/O/0/1
    removed because a card gets read aloud. Stored without separators, displayed
    as `XXXX-XXXX`; input is uppercased and stripped before lookup.
  - **PIN throttling lives on `family_members`, not the session.** Five misses set
    `pin_locked_until = NOW() + 15 min`; a new browser must not hand a guesser five
    fresh tries. The owner setting a new PIN clears both the counter and the lock —
    that is the intended unlock path, since the owner already controls the account.
    A correct PIN presented during a lock is still refused.
  - **PIN accounts are never emailed.** `santa_email_assignment()` returns false on
    an empty recipient instead of writing a junk outbox file, and no other code
    path mails a user who has no address.
  - **Roster ids come from the browser**, so `{id}` is the `family_members` row and
    every query pins it to `fm.circle_id = <the caller's own circle>`. Another
    family's member id is a 404, not a permission branch.
  - **Viewing each other's lists reuses the share token**, not a second read-only
    view: `wishlet_share_token()` (`app/share.php`) mints the same `/w/{token}` the
    Share modal uses, so claiming, owner-blocking and the "never reveal who
    reserved" rule all apply unchanged. Your own lists keep the owner view.
  - **Every list in the circle is visible to the circle.** That matches the app's
    model — a wishlist is a list of what you want, so a parent's list is not a
    secret shopping list. If that assumption ever breaks (a parent keeping gifts
    for a child on their own list), the fix is a per-list `family_shared` flag with
    the switch on the group page, not a change to the sign-in model.
- **Restores:** only soft-deleted rows owned by the caller are restorable; a
  replay against a live row or someone else's row is **404**, not a silent 200.
  An item whose group was also deleted returns to Unassigned rather than into an
  invisible group. Restoring a group does **not** pull items back — group delete
  already moved them out, and reversing that would guess the user's intent.
  Each restore redirects to `/trash` with a one-shot session flash.
- **CSRF:** one shared token (`csrf_token()` in `helpers.php`) for every
  state-changing route — `csrf_field()` in forms, `hx-headers` on `<body>` for
  bare HTMX buttons, `csrf_verify()` in all 15 POST handlers. Replaced the earlier
  per-feature `claim_csrf`/`qs_csrf` tokens, which covered 2 of 9 routes.
  Failure is **419**, set via `header()` — `http_response_code(419)` silently
  returns false because 419 is not in PHP's status list.
- **Session cookie:** `HttpOnly` + `SameSite=Lax`, `Secure` only when the request
  is already HTTPS so local HTTP dev keeps working. Set before `session_start()`
  because the flags can only be applied at cookie-send time.
- **Modal injection safety:** dynamic content goes via `data-*` attributes +
`textContent` (never innerHTML). Item names are HTML-escaped with ENT_QUOTES
at the top of every loop.
- **Credentials:** `db.php` reads env (`$_ENV`). Public repo = assume anything
committed is permanent. `mail_config.php` credentials must be env-based too.
Flip repo to PRIVATE before production launch.
## UX patterns
- **Duplicate names are legal, and displays disambiguate.** Nothing keys off a
  name — every identity is an id — so a child named after a parent is allowed,
  with a warning at creation (`family_name_conflict()`), because the parent can
  still choose a nickname and that is cheaper than any label. Where a name is the
  ONLY identifier — the Secret Santa assignment email, `/santa`, the exclusion
  grid, the child sign-in picker — `person_labels()` escalates short name → full
  name → account type → a number, only as far as needed. Groups with no collision
  keep the short form. The sign-in picker matters most: five failed PINs lock the
  *membership*, so guessing the wrong same-named child locks the other one out.
- **Error visibility:** htmx 2 discards 4xx/5xx by default. Pages with HTMX forms
carry the `htmx-config` meta tag (responseHandling swap [45]xx) BEFORE the htmx
script tag, plus `hx-target-error` on the form. Without this, every error
looks like "nothing happened."
- **Modals:** Flowbite-style markup, vanilla JS, no Flowbite dependency. Shared
instance per page; Esc/backdrop/X/Cancel close; focus restored to opener.
- **Thumbnails:** fixed-size box (`w-14 h-14` class AND inline width/height
fallback) + `w-full h-full object-cover` on the img + `shrink-0` on the box.
Tailwind CDN JIT can miss class combos; inline styles are the belt-and-braces.
- **Clipboard:** `navigator.clipboard` requires a secure context — `wishlet.test`
over HTTP needs the `execCommand` fallback in the share-modal copy button.
- **Return-to:** destructive/action endpoints accept an explicit `return_to`
(validated + ownership-checked) rather than trusting the Referer header.
## Environment
- **`.env` is dotenv syntax, not PHP.** No trailing semicolons, no spaces around
`=`, no `export`. The first production deploy died on `DB_HOST="192.168.1.116";`
— one semicolon, copied from PHP habit. `safeLoad()` only tolerates a *missing*
file, so a malformed one threw `InvalidFileException` from `db.php` line 4 and
printed a stack trace with absolute paths. `db.php` now catches it, logs the
offending **line number** (never the value — it may be a password), and returns a
plain 500. `env_lint()` in `db.php` finds every bad line at once; run
`php -r 'require "db.php";'` on the server to see them without the browser.
- **Dev:** XAMPP, `http://wishlet.test` — can NOT send email (unconfigured
sendmail stub; Mercury is local-only). Don't fight it.
- **Prod:** Linux host, PHPMailer over the HOST'S SMTP relay (not Gmail —
avoids app passwords and rate limits).
- **Linux test box (first deploy is a test, not a launch):** hit `GET /healthz` first —
it reports autoloader, DB, outbox writability, PHP version, clock agreement and
pending migrations in one JSON body (200 ok/degraded, 503 fail). It is public, so it
names checks but hides versions/paths unless you're signed in. Then the four things
that bite, in this order — `vendor/` is gitignored, so `composer install` first or
every request dies on autoload; `.env` must exist (DB_* now read from it, with XAMPP
values as defaults); Apache needs `AllowOverride All` + mod_rewrite or every route
404s; and `storage/mail_outbox/` must be writable by the web user. The log driver now
returns false when it cannot write, instead of claiming success — trust the return
value.
- **Email architecture (built, all three wired):** `app/mail_config.php` driver switch —
`log` on dev (writes rendered emails to `storage/mail_outbox/` as HTML files,
gitignored) / `smtp` on prod. One `send_mail()` API in `app/mailer.php`,
identical call sites in both environments. Wired: verification, claim
notification, invitation (Share modal → `wishlet_invite.php`). Outbox filenames carry
a random suffix: `timestamp_subject` alone collided for a batch sent within the same
second, so each file overwrote the last and five invitations looked like one.
- **Acceptance means "a signed-in human opened it":** an emailed invite (`email` set)
flips to `accepted` + `invited_user_id` + `accepted_at` on the first view by ANY
signed-in account. The invited address is deliberately NOT compared — pending
already grants full access, so matching bought no security and only stranded guests
who registered under a different address. Anonymous views never count: mail scanners
fetch every URL in a message and would fake the whole funnel in seconds. Public
share-link rows (`email IS NULL`) are never marked — they belong to the group, not a
person. Re-inviting the same address reuses the live token. The Share modal lists
these rows with their state (sent / opened + date, N reserved), and shows the
opener's address when it differs from the invited one — that mismatch is the only
signal that a link was forwarded, so it is displayed rather than blocked.
Invite results come back as a one-shot session flash (`invite_flash`), not query
params: the message has to name WHICH addresses were skipped (your own, invalid),
and email addresses do not belong in URLs that land in history and logs.
- **Absolute links come from `absoluteUrl()`** (`app/helpers.php`) — the one place
that derives scheme + host; `url()` already carries the base path. Three handlers
used to each recompute `$scheme` and one never defined it, shipping
`://wishlet.test/...` in a live email. Caught by reading the dev outbox.
- **Claim notification fires on claim only:** the notify block tests
`$action === 'claim' && rowCount() > 0` — an unclaim frees the gift, so mailing
the owner "X reserved Y" would be a lie.
- **Verification replaced the dev shortcut:** the old block printed a live token
into the HTTP response for any Host looking like `wishlet.test` — Host is
attacker-controlled, so that was a leak, not a convenience. The dev hint is now
keyed on `mail_driver() === 'log'` and names the outbox, never the token.
## Hygiene backlog (small, do before launch)
- [x] Delete stale ` copy` files: `index copy.php`, `app/quick_save copy.php`,
`views/home copy.php`, `views/partials/nav copy.php` (`.gitignore` now has `* copy.php`)
- [x] Remove the dev-verify-link block from `views/register.php` (replaced by a
driver-keyed hint that names the outbox, not the token)
- [x] Remove any temporary `display_errors` line from `index.php`
- [x] VERIFY: UNIQUE index on `users.email` — present (duplicated: `email` +
`uq_users_email`; drop the auto-named one next schema touch) → **done in 005**,
`email` dropped, `uq_users_email` kept
- [x] VERIFY: `users.is_tiny_verified` ghost column — already dropped
- [ ] Rotate `yourtag-20` to the real affiliate tag; fill in eBay campaign ID
(currently a placeholder that gets appended to real eBay URLs) — deliberately
deferred until the dev build is signed off, not forgotten
- [x] `storage/` in .gitignore
- [x] Legacy scaffold files removed: `capture.php`, `catalog.php`, `product.php`,
`landwind.html`, `app/routes/test_nav.php`, `views/test-nav.php` and the
`test-nav` route. The catalog feed they served is gone from the dashboard and the
saved-items page too; `products`/`wishlist` were dropped in migration 005
- [x] Serve-side hardening: `.htaccess` now refuses `app/`, `bin/`, `migrations/`,
`storage/`, `vendor/`, `db.php` and `composer.*` by URL, and turns off directory
indexes. Before this, `/storage/mail_outbox/` returned 200 **and listed its
contents** — every verification link and Secret Santa assignment in plain HTML.
Anything that writes to `storage/` must stay unservable, or the log mail driver
becomes a public archive of everyone's email
- [ ] Repo → private before production launch (yours to do — no code change)
- [x] Dev rows pruned with `php bin/prune.php --apply` (dry-run by default):
`TEST`/`TEST2` wishlets and the `contact*@foxlenscreative.com` accounts, plus
their items and invites. Reservations held by a deleted account are **released**,
not deleted — the item belongs to someone else. Live `verification_token`s were
cleared on surviving accounts. The script refuses to run if a target account owns
a list or item that is not itself a target, so it cannot cascade into real work
