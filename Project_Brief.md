I am building a gift registry site like Elfster. mine is called wishlet.com

Currently some code is already in place including the authentication, some tables and some code. I am using php as the backend code with htmx for partial renders.

The structure of the site is as follows: 
|-- app
|   |-- add-item.php
|   |-- affiliate_config.php
|   |-- helpers.php
|   |-- middleware.php
|   |-- quick_save copy.php
|   |-- quick_save.php
|-- images
|   |-- feature-1.png
|   |-- feature-2.png
|   |-- hero.png
|   |-- logo.svg
|-- views
|   |-- partials
|   |   |-- home_wishlist_items.php
|   |   |-- nav copy.php
|   |   |-- nav.php
|   |   |-- wishlet_list.php
|   |-- 404.php
|   |-- home copy.php
|   |-- home.php
|   |-- login.php
|   |-- register.php
|   |-- test-nav.php
|   |-- unassigned.php
|   |-- wishlist.php
|-- .env
|-- .gitignore
|-- .htaccess
|-- android-chrome-192x192.png
|-- android-chrome-512x512.png
|-- apple-touch-icon.png
|-- auth-google.php
|-- auth-google-callback.php
|-- browserconfig.xml
|-- capture.php
|-- catalog.php
|-- composer.json
|-- composer.lock
|-- db.php
|-- favicon.ico
|-- favicon-16x16.png
|-- favicon-32x32.png
|-- google-provider.php
|-- index.php
|-- input.css
|-- landwind.html
|-- LICENSE
|-- mstile-150x150.png
|-- output.css
|-- package.json
|-- package-lock.json
|-- product.php
|-- Project_Brief.md
|-- project-tree.txt
|-- README.md
|-- site.webmanifest
|-- structure.txt
|-- tailwind.config.js
|-- verify.php




I am using PDO and have a dedicated db.php that handles it.
I use index.php to handle the routes.

The piece that I am trying to build the item list on the home page. Here is the views/home.php


# Project Brief: Wishlet (PHP / Tailwind / HTMX)

## 1. Tech Stack & Architecture
- **Backend:** Plain PHP (PDO for MySQL/SQLite, session-based auth via `$_SESSION['user_id']`).
- **Routing:** Single entry point (`index.php`) using `switch ($path)`.
  - Static routes use exact strings (`case '/index':`, `case '/unassigned':`).
  - Dynamic ID routes use `(bool) preg_match(...)` at the bottom of `switch ($path)`, with more specific routes placed above broader ones (e.g., `/wishlist-items/{id}/assign` above `/wishlist-items/{id}`).
- **Frontend:** Server-rendered PHP templates (`views/`) and reusable fragments (`partials/` and `views/partials/`), styled with Tailwind CSS, using HTMX for partial list swaps and progressive enhancement.
- **Helpers & Globals:**
  - `requireAuth()` enforces login.
  - `$base` / `$scriptDir` / `appBasePath()` handles subfolder-safe URLs.
  - Every SQL query scopes records by `user_id = ?`.

## 2. Database Concepts
- **`wishlets`:** Wishlet groups/events (`id`, `user_id`, `name`, `event_type`, `event_date`, etc.).
- **`wishlist_items`:** Individual items (`id`, `user_id`, `wishlet_id`, `item_name`, `product_url`, plus image/detail fields used on the group view).
- **Unassigned Rule:** Items not yet attached to a wishlet group have `wishlet_id IS NULL` (or `0`).

## 3. Completed Features & File Map
- **Dashboard (`views/home.php`):**
  - Displays quick-filter wishlet cards and a filtered item list (`#wishlist-items`).
  - Defaults on initial load (`/` or `/index`) to showing **Unassigned Items** (`$isUnassignedFilter = true`).
  - Includes bookmarklet URL/title prefill support (`$_GET['url']`, `$_GET['title']`).
- **Wishlet Group Cards (`partials/wishlet_list.php`):**
  - Renders wishlet group cards plus a virtual **Unassigned Items** card (`data-wishlet-id="unassigned"`).
  - Clicking a card triggers an HTMX/JS filter via `/wishlist-items-partial`.
  - The Unassigned Items card includes a **Manage Unassigned ->** link to `/unassigned` using `event.stopPropagation()` so it navigates without triggering the card filter.
- **Dashboard Item List (`views/partials/home_wishlist_items.php`):**
  - Centralizes rendering of `#wishlist-items` for both initial load and `/wishlist-items-partial`.
  - Standardized delete modal trigger (`openWishletDeleteModal(this)`).
- **Unassigned Triage Page (`/unassigned` -> `views/unassigned.php`):**
  - Dedicated view listing all `wishlet_id IS NULL OR wishlet_id = 0` items.
  - Each item has a `<form method="POST" action="/wishlist-items/{id}/assign">` with a wishlet group `<select>` (auto-submits on change + fallback **Assign** button).
  - `POST /wishlist-items/{id}/assign` verifies ownership of both item and target wishlet, updates `wishlet_id`, sets `$_SESSION['assigned_flash']`, and redirects back to `/unassigned` where a one-time confirmation banner links directly to `/wishlist/{id}`.

## 4. Next Up (Current Focus)
- **Wishlet Group CRUD & Detail Page (`views/wishlist.php` and `/wishlist/{id}` routes):**
  - Full CRUD for wishlet groups (view, edit, delete group) and managing items inside a group (adding, editing, deleting items, displaying item images).

## 5. Rules for AI Collaborators
1. **Preserve existing conventions:** Keep the `switch ($path)` router style, `$base` URL prefixing, `user_id` ownership checks, and Tailwind + HTMX patterns. Do not introduce heavy frameworks or rewrite working routes unless asked.
2. **Respect page separation:**
   - `views/home.php` = quick dashboard filtering & adding items.
   - `views/unassigned.php` = inbox triage for `wishlet_id IS NULL` items.
   - `views/wishlist.php` = detailed group view with full CRUD and item images.
3. **Ask for specific files before editing:** Before modifying `views/wishlist.php` or its routes, ask me to paste the current `views/wishlist.php` and relevant `index.php` cases so existing column names, IDs, and modal helpers stay intact.