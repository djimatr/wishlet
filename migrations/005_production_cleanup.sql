-- 005 — production cleanup: retire the demo catalog and a duplicate index.
--
-- `products` and `wishlist` were the original demo scaffold: four hardcoded
-- products with an "add to wishlist" toggle. The product is wishlets +
-- wishlist_items now, and the toggle pointed at DELETE /wishlist — a route that
-- was never registered, so every one of those buttons 404'd. The catalog feed
-- has been removed from the dashboard and the saved-items page, leaving both
-- tables unreferenced by any query in app/ or views/.
--
-- `users.email` carried two identical UNIQUE indexes: `email` (arrived with the
-- table) and `uq_users_email`. Two copies of the same constraint cost a write on
-- every insert and confuse `SHOW CREATE TABLE`. Keeping the named one, dropping
-- the unnamed one. Uniqueness is unaffected — same column, same rule.
--
-- Applied by: php bin/migrate.php

ALTER TABLE users DROP INDEX email;

DROP TABLE IF EXISTS wishlist;

DROP TABLE IF EXISTS products;
