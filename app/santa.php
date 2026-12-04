<?php
// app/santa.php — Secret Santa participant discovery and the draw algorithm.
//
// The draw is deliberately a pure function: no PDO, no session, no mail. That is
// what makes it possible to brute-force it in a CLI test without seeding a web
// request. DB and email side effects live in the santa_* wrappers below.

if (!function_exists('santa_owned_wishlet')) {
    /** Group must be live and belong to the caller. */
    function santa_owned_wishlet(PDO $pdo, int $wishletId, int $userId)
    {
        $stmt = $pdo->prepare(
            'SELECT id, name, event_type FROM wishlets
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([$wishletId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('santa_flash')) {
    function santa_flash(string $kind, string $message): void
    {
        $_SESSION['santa_flash'] = ['kind' => $kind, 'message' => $message];
    }
}

if (!function_exists('santa_participants')) {
    /**
     * Owner + signed-in invitees who actually accepted + anyone the organizer
     * added by hand (family children, who have no address to accept an invite
     * with). UNION dedupes, so a family member who is also an accepted invitee
     * counts once.
     */
    function santa_participants(PDO $pdo, int $wishletId, int $ownerId): array
    {
        $stmt = $pdo->prepare(
            'SELECT u.id, u.first_name, u.last_name, u.email, u.account_type
             FROM users u
             WHERE u.id = ?
             UNION
             SELECT DISTINCT u.id, u.first_name, u.last_name, u.email, u.account_type
             FROM wishlet_invites i
             JOIN users u ON u.id = i.invited_user_id
             WHERE i.wishlet_id = ? AND i.status = \'accepted\' AND i.invited_user_id IS NOT NULL
             UNION
             SELECT u.id, u.first_name, u.last_name, u.email, u.account_type
             FROM santa_extra_players p
             JOIN users u ON u.id = p.user_id
             WHERE p.wishlet_id = ?
             ORDER BY id ASC'
        );
        $stmt->execute([$ownerId, $wishletId, $wishletId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('santa_extra_player_ids')) {
    /** user ids the organizer added by hand for this group. */
    function santa_extra_player_ids(PDO $pdo, int $wishletId): array
    {
        $stmt = $pdo->prepare('SELECT user_id FROM santa_extra_players WHERE wishlet_id = ?');
        $stmt->execute([$wishletId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}

if (!function_exists('santa_family_candidates')) {
    /**
     * Family members the organizer could add to this draw: their circle, minus
     * themselves (already in as the owner).
     *
     * Depends on app/family.php being loaded — index.php requires it before this
     * file, and the call only happens inside a request, never at include time.
     */
    function santa_family_candidates(PDO $pdo, int $ownerId): array
    {
        $circle = family_circle_for($pdo, $ownerId);
        if ($circle === null) {
            return [];
        }

        $candidates = [];
        foreach (family_members($pdo, (int) $circle['id']) as $member) {
            if ((int) $member['user_id'] === $ownerId) {
                continue;
            }
            $candidates[] = [
                'id'           => (int) $member['user_id'],
                'first_name'   => (string) $member['first_name'],
                'last_name'    => (string) $member['last_name'],
                'email'        => $member['email'],
                'role'         => (string) $member['role'],
                'account_type' => (string) $member['account_type'],
            ];
        }

        return $candidates;
    }
}

if (!function_exists('santa_set_extra_players')) {
    /**
     * Replace the hand-picked players for a group. $userIds must already have been
     * filtered to family members by the caller — this function trusts its input.
     */
    function santa_set_extra_players(PDO $pdo, int $wishletId, array $userIds): int
    {
        $pdo->prepare('DELETE FROM santa_extra_players WHERE wishlet_id = ?')->execute([$wishletId]);

        $insert = $pdo->prepare(
            'INSERT INTO santa_extra_players (wishlet_id, user_id, created_at) VALUES (?, ?, NOW())'
        );

        $added = 0;
        foreach (array_unique(array_map('intval', $userIds)) as $userId) {
            if ($userId <= 0) {
                continue;
            }
            $insert->execute([$wishletId, $userId]);
            $added++;
        }

        return $added;
    }
}

if (!function_exists('santa_exclusions')) {
    /** giver id => [excluded ids]. Stored both ways; mirrored on save. */
    function santa_exclusions(PDO $pdo, int $wishletId): array
    {
        $stmt = $pdo->prepare('SELECT user_id, excluded_user_id FROM santa_exclusions WHERE wishlet_id = ?');
        $stmt->execute([$wishletId]);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(int) $row['user_id']][(int) $row['excluded_user_id']] = true;
        }
        return $map;
    }
}

if (!function_exists('santa_name')) {
    /** "Alex B" — enough to identify someone without printing a whole address. */
    function santa_name(array $user): string
    {
        return person_short_name($user);
    }
}

if (!function_exists('santa_draw')) {
    /**
     * Return giver id => receiver id, no self-draw, and no giver assigned to an
     * excluded receiver.
     *
     * ONE circle is preferred: it is the guarantee that nobody is stranded in a
     * private two-person swap. But some rule sets make one circle impossible —
     * "children never draw adults" splits the group into two blocks, and a cycle
     * through both blocks would have to alternate perfectly, which almost never
     * balances. So when the single-circle search fails, this falls back to any
     * valid derangement: separate circles beat no draw at all. Callers use
     * santa_is_single_cycle() to tell the organizer which one they got.
     *
     * @throws RuntimeException when constraints have no solution at all.
     */
    function santa_draw(array $participants, array $exclusions): array
    {
        $ids = [];
        foreach ($participants as $p) {
            $ids[(int) (is_array($p) ? $p['id'] : $p)] = true;
        }
        $ids = array_keys($ids);
        $n   = count($ids);

        if ($n < 2) {
            throw new RuntimeException('A draw needs at least two participants.');
        }

        $allowed = array_flip($ids);
        $blocked = [];
        foreach ($ids as $id) {
            $blocked[$id] = [$id => true];           // no self-draw, always
            // The map is [excludedId => true], so iterate KEYS, not values.
            foreach (array_keys($exclusions[$id] ?? []) as $other) {
                $other = (int) $other;
                if (isset($allowed[$other])) {
                    $blocked[$id][$other] = true;
                }
            }
        }

        // Cheap path: any shuffled ordering read as a ring is already a single
        // cycle with no self-draw, so only the exclusions need checking.
        for ($attempt = 0; $attempt < 3000; $attempt++) {
            $ring = $ids;
            shuffle($ring);
            $next = [];
            for ($i = 0; $i < $n; $i++) {
                $giver    = $ring[$i];
                $receiver = $ring[($i + 1) % $n];
                if (isset($blocked[$giver][$receiver])) {
                    continue 2; // try the next shuffle
                }
                $next[$giver] = $receiver;
            }
            return $next;
        }

        // Hard cases: backtracking with premature-cycle pruning. The random-ring
        // pass above handles almost every real group, so this rarely runs.
        for ($attempt = 0; $attempt < 120; $attempt++) {
            $givers = $ids;
            shuffle($givers);
            $next = [];
            $used = [];
            if (santa_backtrack($givers, 0, $ids, $blocked, $next, $used, $n, true)) {
                return $next;
            }
        }

        // Second chance: the same search without insisting on one circle. This is
        // what makes "kids draw kids, adults draw adults" possible.
        for ($attempt = 0; $attempt < 120; $attempt++) {
            $givers = $ids;
            shuffle($givers);
            $next = [];
            $used = [];
            if (santa_backtrack($givers, 0, $ids, $blocked, $next, $used, $n, false)) {
                return $next;
            }
        }

        throw new RuntimeException('No valid draw — loosen the exclusions.');
    }
}

if (!function_exists('santa_backtrack')) {
    function santa_backtrack(array $givers, int $index, array $ids, array $blocked, array &$next, array &$used, int $n, bool $singleCycle): bool
    {
        if ($index === count($givers)) {
            if (!$singleCycle) {
                return true;
            }

            $start = $ids[0];
            $cur   = $start;
            $seen  = [];
            for ($i = 0; $i < $n; $i++) {
                if (isset($seen[$cur]) || !isset($next[$cur])) {
                    return false;
                }
                $seen[$cur] = true;
                $cur = $next[$cur];
            }
            return $cur === $start && count($seen) === $n;
        }

        $giver = $givers[$index];
        $receivers = $ids;
        shuffle($receivers);

        foreach ($receivers as $receiver) {
            if (isset($blocked[$giver][$receiver]) || isset($used[$receiver])) {
                continue;
            }

            // Would this edge close a cycle before everyone has been assigned?
            // Only a problem when one circle is required — otherwise closing early
            // is just the end of one of several valid circles.
            if ($singleCycle) {
                $cur   = $receiver;
                $steps = 0;
                while (isset($next[$cur])) {
                    $cur = $next[$cur];
                    $steps++;
                    if ($cur === $giver) {
                        continue 2;
                    }
                    if ($steps > $n) {
                        break;
                    }
                }
            }

            $next[$giver]  = $receiver;
            $used[$receiver] = true;
            if (santa_backtrack($givers, $index + 1, $ids, $blocked, $next, $used, $n, $singleCycle)) {
                return true;
            }
            unset($next[$giver], $used[$receiver]);
        }

        return false;
    }
}

if (!function_exists('santa_is_single_cycle')) {
    /** True when the mapping is one loop covering everyone (the preferred shape). */
    function santa_is_single_cycle(array $mapping): bool
    {
        $n = count($mapping);
        if ($n === 0) {
            return true;
        }

        $start = array_key_first($mapping);
        $cur   = $start;
        $seen  = 0;

        while ($seen < $n) {
            if (!isset($mapping[$cur])) {
                return false;
            }
            $cur = (int) $mapping[$cur];
            $seen++;
            if ($cur === (int) $start) {
                return $seen === $n;
            }
        }

        return false;
    }
}

if (!function_exists('santa_add_exclusion_pair')) {
    /**
     * Write one mutual exclusion (both directions). Returns 1 when the pair was
     * new, 0 when it was already fully blocked — so a preset can report how many
     * rules it actually added instead of counting no-ops.
     */
    function santa_add_exclusion_pair(PDO $pdo, int $wishletId, int $a, int $b): int
    {
        $insert = $pdo->prepare(
            'INSERT IGNORE INTO santa_exclusions (wishlet_id, user_id, excluded_user_id, created_at)
             VALUES (?, ?, ?, NOW())'
        );

        $insert->execute([$wishletId, $a, $b]);
        $added = $insert->rowCount();

        $insert->execute([$wishletId, $b, $a]);
        $added += $insert->rowCount();

        return $added > 0 ? 1 : 0;
    }
}

if (!function_exists('santa_save_draw')) {
    /** Replace any previous draw for this group. */
    function santa_save_draw(PDO $pdo, int $wishletId, array $mapping): void
    {
        $pdo->prepare('DELETE FROM santa_assignments WHERE wishlet_id = ?')->execute([$wishletId]);
        $ins = $pdo->prepare(
            'INSERT INTO santa_assignments
                (wishlet_id, giver_user_id, receiver_user_id, drawn_at)
             VALUES (?, ?, ?, NOW())'
        );
        foreach ($mapping as $giver => $receiver) {
            $ins->execute([$wishletId, (int) $giver, (int) $receiver]);
        }
    }
}

if (!function_exists('santa_assignment_sql')) {
    function santa_assignment_sql(): string
    {
        return 'SELECT a.id, a.wishlet_id, a.giver_user_id, a.receiver_user_id,
                       a.drawn_at, a.notified_at,
                       w.user_id AS owner_id,
                       g.email, g.first_name AS giver_name,
                       r.first_name AS receiver_first, r.last_name AS receiver_last,
                       w.name AS list_name, link.token
                FROM santa_assignments a
                JOIN users g ON g.id = a.giver_user_id
                JOIN users r ON r.id = a.receiver_user_id
                JOIN wishlets w ON w.id = a.wishlet_id
                LEFT JOIN (
                    SELECT wishlet_id, token FROM wishlet_invites
                    WHERE email IS NULL AND status IN (\'pending\', \'accepted\')
                    GROUP BY wishlet_id
                ) link ON link.wishlet_id = w.id';
    }
}

if (!function_exists('santa_email_assignment')) {
    /**
     * One email. Returns false if the mail layer could not write/send it.
     *
     * $labels is the group's id => label map from person_labels(). Without it two
     * people sharing a name both read "Dom J." and the recipient is a guess.
     */
    function santa_email_assignment(array $row, array $labels = []): bool
    {
        // Child accounts have no address (see app/family.php). They still see the
        // assignment on /santa; there is simply nothing to send, and calling the
        // mailer with an empty recipient would write a junk outbox file.
        if (trim((string) ($row['email'] ?? '')) === '') {
            return false;
        }

        $receiverId = (int) ($row['receiver_user_id'] ?? 0);
        $receiver   = $labels[$receiverId] ?? santa_name([
            'first_name' => $row['receiver_first'],
            'last_name'  => $row['receiver_last'],
        ]);
        $listName = (string) $row['list_name'];
        $body = '<p style="font-family:sans-serif">Your Secret Santa draw for <strong>'
            . htmlspecialchars($listName, ENT_QUOTES, 'UTF-8') . '</strong> is ready.</p>'
            . '<p style="font-family:sans-serif;font-size:18px">You are buying for <strong>'
            . htmlspecialchars($receiver, ENT_QUOTES, 'UTF-8') . '</strong>.</p>';

        if (!empty($row['token'])) {
            $link = absoluteUrl(url('shared.view', ['token' => $row['token']]));
            $body .= '<p style="font-family:sans-serif"><a href="'
                . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">View the wish list</a></p>';
        }
        $body .= '<p style="font-family:sans-serif;color:#64748b;font-size:13px">'
            . 'Only you can see this assignment. Keep it a surprise.</p>';

        return send_mail(
            (string) $row['email'],
            (string) $row['giver_name'],
            'Your Secret Santa assignment for "' . $listName . '"',
            $body
        );
    }
}

if (!function_exists('santa_notify')) {
    /**
     * Email every giver. Failed sends keep notified_at NULL so they can be retried.
     *
     * A giver with no address (a family child) is not a failure: there is nothing
     * to send, and the assignment is already waiting on /santa the moment they
     * sign in. Those rows are marked delivered and counted separately, so the
     * organizer's "notified" number stays honest and the flash does not cry wolf
     * about emails that were never meant to exist.
     */
    function santa_notify(PDO $pdo, int $wishletId): array
    {
        $ownerStmt = $pdo->prepare('SELECT user_id FROM wishlets WHERE id = ?');
        $ownerStmt->execute([$wishletId]);
        $labels = person_labels(
            santa_participants($pdo, $wishletId, (int) $ownerStmt->fetchColumn())
        );

        $stmt = $pdo->prepare(santa_assignment_sql() . ' WHERE a.wishlet_id = ?');
        $stmt->execute([$wishletId]);

        $sent    = 0;
        $failed  = 0;
        $noEmail = 0;

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $mark = $pdo->prepare('UPDATE santa_assignments SET notified_at = NOW() WHERE id = ?');

            if (trim((string) ($row['email'] ?? '')) === '') {
                $mark->execute([(int) $row['id']]);
                $noEmail++;
                continue;
            }

            if (santa_email_assignment($row, $labels)) {
                $mark->execute([(int) $row['id']]);
                $sent++;
            } else {
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'no_email' => $noEmail];
    }
}

if (!function_exists('santa_notify_one')) {
    /** Resend one assignment to its giver. */
    function santa_notify_one(PDO $pdo, int $assignmentId): bool
    {
        $stmt = $pdo->prepare(santa_assignment_sql() . ' WHERE a.id = ?');
        $stmt->execute([$assignmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return false;
        }

        $labels = person_labels(
            santa_participants($pdo, (int) $row['wishlet_id'], (int) $row['owner_id'])
        );

        if (!santa_email_assignment($row, $labels)) {
            return false;
        }
        $pdo->prepare('UPDATE santa_assignments SET notified_at = NOW() WHERE id = ?')
            ->execute([$assignmentId]);
        return true;
    }
}
