<?php
// app/family.php — family circles: child accounts that sign in without an email.
//
// The model, in one paragraph: a family circle belongs to one parent. Children
// are REAL `users` rows (account_type='child') with no email and no password, so
// every existing feature — wishlets, items, claims, sharing — works for them
// without a single special case. They prove who they are with three things: a
// family join code (which family), a name from that family's roster (which kid),
// and a numeric PIN (proof). Nothing is ever emailed to a child, because there is
// nowhere to send it.
//
// Why a code instead of per-child usernames: a seven-year-old can copy eight
// characters off a card, but "mia.wishlet" plus a password is an adult's login.
// The code also lets a parent hand one card to the whole household.

if (!function_exists('family_code_alphabet')) {
    /** No I, O, 0 or 1 — the characters people mistype when reading a card. */
    function family_code_alphabet(): string
    {
        return 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    }
}

if (!function_exists('family_new_code')) {
    function family_new_code(): string
    {
        $alphabet = family_code_alphabet();
        $max      = strlen($alphabet) - 1;
        $code     = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, $max)];
        }
        return $code;
    }
}

if (!function_exists('family_normalize_code')) {
    /** "abcd-2345 " → "ABCD2345". The stored form never carries separators. */
    function family_normalize_code(string $raw): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $raw));
    }
}

if (!function_exists('family_format_code')) {
    /** "ABCD2345" → "ABCD-2345", the shape printed on the sign-in card. */
    function family_format_code(string $code): string
    {
        $code = family_normalize_code($code);
        return strlen($code) === 8 ? substr($code, 0, 4) . '-' . substr($code, 4) : $code;
    }
}

if (!function_exists('family_pin_valid')) {
    function family_pin_valid(string $pin): bool
    {
        return (bool) preg_match('/^[0-9]{4,6}$/', $pin);
    }
}

if (!function_exists('family_circle_for')) {
    /**
     * The live circle this user belongs to, with their own membership row.
     * A user belongs to at most one circle; the app enforces that on the way in.
     */
    function family_circle_for(PDO $pdo, int $userId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT c.id, c.owner_user_id, c.name, c.join_code,
                    fm.id AS member_id, fm.role
             FROM family_members fm
             JOIN family_circles c ON c.id = fm.circle_id
             WHERE fm.user_id = ? AND fm.removed_at IS NULL
             ORDER BY c.id ASC
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }
}

if (!function_exists('family_circle_by_code')) {
    function family_circle_by_code(PDO $pdo, string $code): ?array
    {
        $code = family_normalize_code($code);
        if ($code === '') {
            return null;
        }

        $stmt = $pdo->prepare(
            'SELECT id, owner_user_id, name, join_code FROM family_circles WHERE join_code = ? LIMIT 1'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }
}

if (!function_exists('family_members')) {
    /**
     * Everyone in the circle, parents first. $childrenOnly is what the sign-in
     * page uses: a parent proves identity with an email elsewhere, and a parent
     * account has no PIN to check.
     */
    function family_members(PDO $pdo, int $circleId, bool $childrenOnly = false): array
    {
        $sql = "SELECT fm.id AS member_id, fm.role, fm.pin_failed_count, fm.pin_locked_until,
                       u.id AS user_id, u.first_name, u.last_name, u.account_type, u.email
                FROM family_members fm
                JOIN users u ON u.id = fm.user_id
                WHERE fm.circle_id = ? AND fm.removed_at IS NULL";

        if ($childrenOnly) {
            $sql .= " AND fm.role = 'child'";
        }

        $sql .= " ORDER BY (fm.role = 'parent') DESC, fm.id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$circleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('family_lists')) {
    /**
     * user_id => their live groups, with an item count. One query for the whole
     * family: the page always renders every member, so per-member queries would
     * be N+1 for no benefit.
     */
    function family_lists(PDO $pdo, array $userIds): array
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        if ($userIds === []) {
            return [];
        }

        $in   = implode(',', array_fill(0, count($userIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT w.id, w.user_id, w.name, w.event_type, w.event_date,
                    (SELECT COUNT(*) FROM wishlist_items wi
                      WHERE wi.wishlet_id = w.id AND wi.deleted_at IS NULL) AS item_count
             FROM wishlets w
             WHERE w.user_id IN ($in) AND w.deleted_at IS NULL
             ORDER BY w.event_date IS NULL, w.event_date ASC, w.id DESC"
        );
        $stmt->execute($userIds);

        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(int) $row['user_id']][] = $row;
        }

        return $map;
    }
}

if (!function_exists('family_create_child')) {
    /**
     * Create the account and the membership together. Half a child (a user with
     * no way to sign in, or a membership pointing at nothing) is worse than a
     * clean failure, so this is one transaction.
     */
    function family_create_child(PDO $pdo, int $circleId, string $first, string $last, string $pin): int
    {
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                "INSERT INTO users (first_name, last_name, email, account_type, password_hash, pin_hash, is_verified)
                 VALUES (?, ?, NULL, 'child', NULL, ?, 1)"
            )->execute([$first, $last, password_hash($pin, PASSWORD_DEFAULT)]);

            $childId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                "INSERT INTO family_members (circle_id, user_id, role) VALUES (?, ?, 'child')"
            )->execute([$circleId, $childId]);

            $pdo->commit();
            return $childId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

if (!function_exists('family_signin')) {
    /**
     * Check a PIN against a membership row.
     *
     * Throttling is stored on the membership, not the session: a guesser who
     * opens a fresh browser must not get a fresh set of five tries. Five misses
     * lock the door for 15 minutes; a parent resetting the PIN clears it, which
     * is the intended "unlock" path (a parent is already trusted with the PIN).
     *
     * @return array{ok:bool,error:string}
     */
    function family_signin(PDO $pdo, array $member, string $pin): array
    {
        $memberId = (int) $member['member_id'];

        if (!empty($member['pin_locked_until']) && strtotime((string) $member['pin_locked_until']) > time()) {
            $minutes = max(1, (int) ceil((strtotime((string) $member['pin_locked_until']) - time()) / 60));
            return [
                'ok'    => false,
                'error' => 'Too many tries. Ask a grown-up to set a new PIN, or wait ' . $minutes . ' more minute'
                    . ($minutes === 1 ? '' : 's') . '.',
            ];
        }

        $stmt = $pdo->prepare('SELECT pin_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $member['user_id']]);
        $hash = (string) $stmt->fetchColumn();

        if ($hash !== '' && password_verify($pin, $hash)) {
            $pdo->prepare('UPDATE family_members SET pin_failed_count = 0, pin_locked_until = NULL WHERE id = ?')
                ->execute([$memberId]);

            return ['ok' => true, 'error' => ''];
        }

        $failed = (int) $member['pin_failed_count'] + 1;

        if ($failed >= 5) {
            $pdo->prepare(
                'UPDATE family_members
                 SET pin_failed_count = 0, pin_locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                 WHERE id = ?'
            )->execute([$memberId]);

            return [
                'ok'    => false,
                'error' => 'Too many tries. Ask a grown-up to set a new PIN, or wait 15 minutes.',
            ];
        }

        $pdo->prepare('UPDATE family_members SET pin_failed_count = ? WHERE id = ?')
            ->execute([$failed, $memberId]);

        $left = 5 - $failed;
        return [
            'ok'    => false,
            'error' => 'That PIN did not match. ' . ($left === 1 ? 'One try left.' : $left . ' tries left.'),
        ];
    }
}

if (!function_exists('family_name_conflict')) {
    /**
     * True when another member of this circle already has the same full name.
     *
     * Not an error — children are often named after a parent — but the sign-in
     * roster and the Secret Santa draw both identify people by name, so the
     * parent should hear about it while they can still choose a nickname.
     * Pass $ignoreMemberId when editing, so a rename does not collide with itself.
     */
    function family_name_conflict(PDO $pdo, int $circleId, string $first, string $last, int $ignoreMemberId = 0): bool
    {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM family_members fm
             JOIN users u ON u.id = fm.user_id
             WHERE fm.circle_id = ? AND fm.removed_at IS NULL AND fm.id <> ?
               AND LOWER(TRIM(u.first_name)) = LOWER(TRIM(?))
               AND LOWER(TRIM(u.last_name))  = LOWER(TRIM(?))
             LIMIT 1'
        );
        $stmt->execute([$circleId, $ignoreMemberId, $first, $last]);

        return $stmt->fetchColumn() !== false;
    }
}

if (!function_exists('family_flash')) {
    function family_flash(string $kind, string $message): void
    {
        $_SESSION['family_flash'] = ['kind' => $kind, 'message' => $message];
    }
}

if (!function_exists('family_owned_circle')) {
    /** The circle the caller OWNS — the only one whose roster they may edit. */
    function family_owned_circle(PDO $pdo, int $userId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id, owner_user_id, name, join_code FROM family_circles WHERE owner_user_id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }
}
