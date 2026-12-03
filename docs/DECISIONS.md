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

**Sharing tokens — one table, two kinds of invite:** `wishlet_invites` holds both
the public share link and emailed invitations, distinguished by `email`:
`email IS NULL` = the group's share link, `email` set = an invitation to one
person. Consequences worth remembering:

- The share link is NOT a column on `wishlets`. `wishlet_view.php` mints it lazily
  (16 random bytes → 32 hex, `status='pending'`) and reuses it, which is what makes
  the link stable across visits.
- "Rotate" revokes only link rows (`WHERE wishlet_id = ? AND email IS NULL AND
  status <> 'revoked'`) — drop that `email IS NULL` and rotating a link silently
  kills outstanding emailed invitations.
- `/w/{token}` resolves only when `status IN ('pending','accepted')` AND the group
  is not soft-deleted. Revoked or unknown tokens get the 404 page, not an error.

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
- **CSRF:** `claim_csrf` session token for claim/unclaim forms; `qs_csrf` for
  quick-save. Scoped per feature, hash_equals-verified.
- **Modal injection safety:** dynamic content goes via `data-*` attributes +
  `textContent` (never innerHTML). Item names are HTML-escaped with ENT_QUOTES
  at the top of every loop.
- **Credentials:** `db.php` reads env (`$_ENV`). Public repo = assume anything
  committed is permanent. `mail_config.php` credentials must be env-based too.
  Flip repo to PRIVATE before production launch.

## UX patterns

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

- **Dev:** XAMPP, `http://wishlet.test` — can NOT send email (unconfigured
  sendmail stub; Mercury is local-only). Don't fight it.
- **Prod:** Linux host, PHPMailer over the HOST'S SMTP relay (not Gmail —
  avoids app passwords and rate limits).
- **Email architecture (built, partially wired):** `app/mail_config.php` driver
  switch — `log` on dev (writes rendered emails to `storage/mail_outbox/` as HTML
  files, gitignored) / `smtp` on prod. One `send_mail()` API in `app/mailer.php`,
  identical call sites in both environments. SMTP host comes from `MAIL_HOST`
  so prod points at the host's own relay, per the decision above.
  Wired today: claim notification (`app/routes/shared_claim.php`). Still to wire:
  invitation (Share modal) and verification.
- **Claim notification fires on claim only.** The notify block tests
  `$action === 'claim' && $upd->rowCount() > 0`, not `rowCount()` alone — an
  unclaim frees the gift again, so mailing the owner "X reserved Y" is a lie.
  Both this and the missing `$scheme` in that handler's `$listUrl` (it rendered
  as `://wishlet.test/...`) were caught by dumping the dev outbox and reading
  the file, 2026-12-02 — cheap check, do it after touching any mail call site.
- **Dev verify shortcut (temporary, must die before launch):** until verification
  email is wired, `views/register.php` renders a token-bearing verify link. It is
  gated on `HTTP_HOST` (`wishlet.test` / `localhost`), which is not a real gate —
  Host is attacker-controlled, and the block leaks a live verification token to
  whoever asks. `APP_ENV` does not exist in this codebase yet; introducing it and
  gating on that is the intended fix.

## Affiliate IDs — deferred to production cutover

**Decision:** `app/affiliate_config.php` keeps its placeholder IDs (`yourtag-20`
for Amazon, `YOUR_EBAY_CAMPAIGN_ID` for eBay) for the rest of development. They
get swapped once the full dev build is tested and the site is ready to go live.

**Why defer rather than fill in early:** dev and QA clicking generates junk
clicks and pollutes attribution in the affiliate dashboards, and some programs
want a live, reviewable site before issuing or approving the real IDs. Nothing
breaks meanwhile — links still resolve, they're just untracked. The values are
also not secrets (they ride in every outbound URL), so there's no leak risk in
leaving placeholders committed.

**Cutover checklist (one file, two lines):**

- `amazon` → `'value' => 'yourtag-20'` becomes the real Associates tag (line 22)
- `ebay` → `'value' => 'YOUR_EBAY_CAMPAIGN_ID'` becomes the real EPN Campaign ID (line 29)
- Etsy/Awin block: uncomment and fill `awinmid`/`awinaffid` only if approved
- Verify: click one Amazon and one eBay item through the app, confirm the
  outbound URL carries `tag=` / `campid=` with the real value

## Hygiene backlog (small, do before launch)

Done 2026-12-02 — the rest is still open.

- [x] Delete stale ` copy` files: `index copy.php`, `app/quick_save copy.php`,
      `views/home copy.php`, `views/partials/nav copy.php` — removed via `git rm`.
      `.gitignore` gained `* copy.php` (the old `*.copy.php` never matched the
      space-in-name form, which is why they stayed tracked for so long).
- [x] `storage/` in `.gitignore`
- [x] `display_errors` — verified absent from `index.php`
- [x] VERIFY: UNIQUE index on `users.email` — present. Note: there are TWO
      (`email` and `uq_users_email`, both non_unique=0). Redundant; drop the
      auto-named one on the next schema touch.
- [x] VERIFY: `users.is_tiny_verified` — absent, column already gone.
- [ ] Remove the dev-verify-link block from `views/register.php`, or gate it on
      `APP_ENV` (which must be introduced first — see Email/Environment above).
      Still gated on `HTTP_HOST` today.
- [ ] Affiliate IDs: real Amazon tag + eBay campaign ID — **deferred on purpose**,
      see "Affiliate IDs — deferred to production cutover" above. Not a dev task.
- [ ] Legacy scaffold files to review/remove: `capture.php`, `catalog.php`,
      `product.php`, `landwind.html`; the legacy `wishlist`/`products` tables
- [ ] Repo → private before production launch
