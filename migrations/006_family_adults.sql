-- 006 — a family circle is not only for children.
--
-- The first cut assumed "no email address" meant "child", so the only two roles
-- were parent and child. But an uncle, an aunt or a grandparent is often in
-- exactly the same position: no address worth using, or one they never read, and
-- a password they will not remember. The account mechanism was always the right
-- one — a real `users` row with no email and a PIN — only the label was wrong.
--
-- So `role` gains 'adult'. `users.account_type` is NOT touched: an adult family
-- member stays account_type='adult', which keeps two things honest for free —
-- person_labels() still disambiguates them as "(adult)", and the Secret Santa
-- "children never draw adults" preset still counts them as an adult.
--
-- Default moves from 'child' to 'adult' because a bare INSERT should not quietly
-- create a child. Every insert in the app names the role explicitly anyway.
--
-- Applied by: php bin/migrate.php

ALTER TABLE family_members
    MODIFY COLUMN role ENUM('parent', 'adult', 'child') NOT NULL DEFAULT 'adult';
