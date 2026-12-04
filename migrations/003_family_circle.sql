-- 003 — Family circle: child accounts that sign in without an email address.
--
-- A child is a REAL users row, not a sub-profile. Everything downstream
-- (wishlets, wishlist_items, claims, santa_assignments) keys off users.id, so
-- making children real accounts means lists, reservations and sharing work for
-- them with no special-casing. The only difference is how they prove who they
-- are: no email, no password — a family join code plus a numeric PIN.
--
-- email becomes NULLable for exactly that reason. MySQL/MariaDB allow many NULLs
-- under a UNIQUE index, so the existing uniqueness guarantee on real addresses
-- is untouched. Adult rows keep their address; child rows have none.
--
-- pin_hash lives on the account (the PIN belongs to the person), while the
-- failed-attempt counter and lockout live on the membership (they describe one
-- family's door, not the person). Keeping them apart is what lets a parent
-- reset a PIN without losing the lockout history by accident.
--
-- Applied by: php bin/migrate.php

ALTER TABLE users
    MODIFY COLUMN email VARCHAR(255) NULL,
    ADD COLUMN account_type ENUM('adult','child') NOT NULL DEFAULT 'adult' AFTER email,
    ADD COLUMN pin_hash VARCHAR(255) NULL AFTER password_hash;

CREATE TABLE IF NOT EXISTS family_circles (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    owner_user_id INT NOT NULL,
    name          VARCHAR(80) NOT NULL,
    join_code     CHAR(8) NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_family_join_code (join_code),
    KEY idx_family_owner (owner_user_id),
    CONSTRAINT fk_family_owner FOREIGN KEY (owner_user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS family_members (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    circle_id        INT NOT NULL,
    user_id          INT NOT NULL,
    role             ENUM('parent','child') NOT NULL DEFAULT 'child',
    pin_failed_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    pin_locked_until DATETIME NULL,
    removed_at       DATETIME NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_family_member (circle_id, user_id),
    KEY idx_family_member_user (user_id),
    CONSTRAINT fk_fm_circle FOREIGN KEY (circle_id) REFERENCES family_circles (id) ON DELETE CASCADE,
    CONSTRAINT fk_fm_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
