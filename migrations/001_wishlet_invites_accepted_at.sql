-- 001 — record when an emailed invitation was actually opened.
--
-- Supports the invite funnel: sent (created_at) → opened (accepted_at) → claimed
-- (wishlist_items.claimed_at). Nullable because pending/revoked invites never
-- have one, and because link-style rows (email IS NULL) are never accepted.
--
-- Applied by: php bin/migrate.php

ALTER TABLE wishlet_invites
    ADD COLUMN accepted_at DATETIME NULL AFTER status;
