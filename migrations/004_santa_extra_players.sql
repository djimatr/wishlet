-- 004 — Secret Santa: extra players beyond the owner and accepted invitees.
--
-- The draw has always been "owner + everyone who accepted an invite". Family
-- children break that assumption: they have no email address, so they can never
-- accept an invite, and they would never appear in a family draw.
--
-- This table holds the players the organizer adds by hand. It is deliberately an
-- ADDITIVE list, not the full roster: owner and accepted invitees stay implicit,
-- so inviting someone new still pulls them into the next draw without the
-- organizer having to re-save a selection. A family member who is ALSO an
-- accepted invitee appears once — santa_participants() UNIONs the sources.
--
-- Applied by: php bin/migrate.php

CREATE TABLE IF NOT EXISTS santa_extra_players (
    wishlet_id INT NOT NULL,
    user_id    INT NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (wishlet_id, user_id),
    KEY idx_santa_extra_players_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
