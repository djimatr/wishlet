-- 002 — Secret Santa exclusions and assignments.
--
-- Exclusions are stored in BOTH directions: selecting a pair in the UI inserts
-- (A→B) and (B→A), so a draw can never make two excluded people match each other.
-- Assignments are one row per giver per group; the unique receiver key is what
-- makes the draw a permutation rather than a many-to-one list.
--
-- Applied by: php bin/migrate.php

CREATE TABLE IF NOT EXISTS santa_exclusions (
    wishlet_id       INT NOT NULL,
    user_id          INT NOT NULL,
    excluded_user_id INT NOT NULL,
    created_at       DATETIME NOT NULL,
    PRIMARY KEY (wishlet_id, user_id, excluded_user_id),
    KEY idx_santa_exclusions_group (wishlet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS santa_assignments (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    wishlet_id       INT NOT NULL,
    giver_user_id    INT NOT NULL,
    receiver_user_id INT NOT NULL,
    drawn_at         DATETIME NOT NULL,
    notified_at      DATETIME NULL,
    UNIQUE KEY uq_santa_giver (wishlet_id, giver_user_id),
    UNIQUE KEY uq_santa_receiver (wishlet_id, receiver_user_id),
    KEY idx_santa_assignments_giver (giver_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
