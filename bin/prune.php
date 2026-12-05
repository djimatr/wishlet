#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Remove development data before the production dump.
 *
 * Launch ships the dev database as-is, so anything left here goes live. This
 * deletes only the rows that are unambiguously scaffolding:
 *
 *   - wishlets named TEST / TEST2 (the smoke-test groups)
 *   - accounts matching contact%@foxlenscreative.com (throwaway signups)
 *
 * Everything those rows depend on goes with them — items, invites, Santa
 * assignments, family memberships. Two guards stop it from eating real work:
 * an account that owns a list or an item which is NOT itself being pruned is
 * skipped rather than cascaded, and nothing runs at all without --apply.
 *
 * Usage:
 *   php bin/prune.php           # report only, changes nothing
 *   php bin/prune.php --apply   # do it, inside one transaction
 *   php bin/prune.php --force   # allow the cascade guard to be overridden
 */

require_once __DIR__ . '/../db.php';

$apply = in_array('--apply', $argv, true);
$force = in_array('--force', $argv, true);

/* ------------------------------------------------------------- selection */

$stmt = $pdo->prepare("SELECT id, name FROM wishlets WHERE name IN ('TEST', 'TEST2') ORDER BY id");
$stmt->execute();
$wishlets = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT id, first_name, last_name, email FROM users
      WHERE email LIKE ?
      ORDER BY id"
);
$stmt->execute(['contact%@foxlenscreative.com']);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$wishletIds = array_map(static fn(array $w): int => (int) $w['id'], $wishlets);
$userIds    = array_map(static fn(array $u): int => (int) $u['id'], $users);

if ($wishletIds === [] && $userIds === []) {
    echo "Nothing to prune — the database is already clean.\n";
    exit(0);
}

/* ---------------------------------------------------------------- guards */

$skipped = [];
$blocked = [];

if ($userIds !== []) {
    $in = implode(',', array_fill(0, count($userIds), '?'));

    // Lists owned by a target account that are NOT themselves being pruned.
    $stmt = $pdo->prepare(
        "SELECT id, name, user_id FROM wishlets WHERE user_id IN ({$in})"
    );
    $stmt->execute($userIds);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (!in_array((int) $row['id'], $wishletIds, true)) {
            $blocked[] = "account #{$row['user_id']} owns wishlet #{$row['id']} "
                . "\"{$row['name']}\", which is not a prune target";
        }
    }

    // Items owned by a target account outside the pruned wishlets.
    $stmt = $pdo->prepare(
        "SELECT id, item_name, user_id, wishlet_id FROM wishlist_items
          WHERE user_id IN ({$in})"
    );
    $stmt->execute($userIds);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (!in_array((int) $row['wishlet_id'], $wishletIds, true)) {
            $blocked[] = "account #{$row['user_id']} owns item #{$row['id']} "
                . "\"{$row['item_name']}\", which is not inside a prune target";
        }
    }
}

if ($blocked !== [] && !$force) {
    fwrite(STDERR, "Refusing to prune — these would be destroyed as a side effect:\n");
    foreach ($blocked as $line) {
        fwrite(STDERR, "  - {$line}\n");
    }
    fwrite(STDERR, "\nRe-run with --force if that is really what you want.\n");
    exit(1);
}

/* ------------------------------------------------------------------ plan */

/** @var list<array{label:string, count:int, sql:string, params:array}> $steps */
$steps = [];
$wishletIn = $wishletIds === [] ? null : implode(',', array_fill(0, count($wishletIds), '?'));
$userIn    = $userIds === [] ? null : implode(',', array_fill(0, count($userIds), '?'));

$add = static function (string $label, string $countSql, array $params, string $sql, array $sqlParams) use ($pdo, &$steps): void {
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $count = (int) $stmt->fetchColumn();
    if ($count > 0) {
        $steps[] = ['label' => $label, 'count' => $count, 'sql' => $sql, 'params' => $sqlParams];
    }
};

if ($wishletIn !== null) {
    $add('Santa assignments in pruned wishlets',
        "SELECT COUNT(*) FROM santa_assignments WHERE wishlet_id IN ({$wishletIn})", $wishletIds,
        "DELETE FROM santa_assignments WHERE wishlet_id IN ({$wishletIn})", $wishletIds);

    $add('Santa exclusions in pruned wishlets',
        "SELECT COUNT(*) FROM santa_exclusions WHERE wishlet_id IN ({$wishletIn})", $wishletIds,
        "DELETE FROM santa_exclusions WHERE wishlet_id IN ({$wishletIn})", $wishletIds);

    $add('Santa extra players in pruned wishlets',
        "SELECT COUNT(*) FROM santa_extra_players WHERE wishlet_id IN ({$wishletIn})", $wishletIds,
        "DELETE FROM santa_extra_players WHERE wishlet_id IN ({$wishletIn})", $wishletIds);

    $add('Invitations in pruned wishlets',
        "SELECT COUNT(*) FROM wishlet_invites WHERE wishlet_id IN ({$wishletIn})", $wishletIds,
        "DELETE FROM wishlet_invites WHERE wishlet_id IN ({$wishletIn})", $wishletIds);

    $add('Items in pruned wishlets',
        "SELECT COUNT(*) FROM wishlist_items WHERE wishlet_id IN ({$wishletIn})", $wishletIds,
        "DELETE FROM wishlist_items WHERE wishlet_id IN ({$wishletIn})", $wishletIds);
}

if ($userIn !== null) {
    $add('Santa assignments involving pruned accounts',
        "SELECT COUNT(*) FROM santa_assignments WHERE giver_user_id IN ({$userIn}) OR receiver_user_id IN ({$userIn})",
        array_merge($userIds, $userIds),
        "DELETE FROM santa_assignments WHERE giver_user_id IN ({$userIn}) OR receiver_user_id IN ({$userIn})",
        array_merge($userIds, $userIds));

    $add('Santa exclusions involving pruned accounts',
        "SELECT COUNT(*) FROM santa_exclusions WHERE user_id IN ({$userIn}) OR excluded_user_id IN ({$userIn})",
        array_merge($userIds, $userIds),
        "DELETE FROM santa_exclusions WHERE user_id IN ({$userIn}) OR excluded_user_id IN ({$userIn})",
        array_merge($userIds, $userIds));

    $add('Santa extra-player rows for pruned accounts',
        "SELECT COUNT(*) FROM santa_extra_players WHERE user_id IN ({$userIn})", $userIds,
        "DELETE FROM santa_extra_players WHERE user_id IN ({$userIn})", $userIds);

    $add('Family memberships of pruned accounts',
        "SELECT COUNT(*) FROM family_members WHERE user_id IN ({$userIn})", $userIds,
        "DELETE FROM family_members WHERE user_id IN ({$userIn})", $userIds);

    $add('Items owned by pruned accounts',
        "SELECT COUNT(*) FROM wishlist_items WHERE user_id IN ({$userIn})", $userIds,
        "DELETE FROM wishlist_items WHERE user_id IN ({$userIn})", $userIds);

    $add('Invitations addressed to pruned accounts',
        "SELECT COUNT(*) FROM wishlet_invites WHERE invited_user_id IN ({$userIn})", $userIds,
        "DELETE FROM wishlet_invites WHERE invited_user_id IN ({$userIn})", $userIds);

    $add('Reservations held by pruned accounts (released, not deleted)',
        "SELECT COUNT(*) FROM wishlist_items WHERE claimed_by IN ({$userIn})", $userIds,
        "UPDATE wishlist_items SET claimed_by = NULL, claimed_at = NULL WHERE claimed_by IN ({$userIn})",
        $userIds);

    $add('Wishlets owned by pruned accounts',
        "SELECT COUNT(*) FROM wishlets WHERE user_id IN ({$userIn})", $userIds,
        "DELETE FROM wishlets WHERE user_id IN ({$userIn})", $userIds);

    $add('Family circles owned by pruned accounts',
        "SELECT COUNT(*) FROM family_circles WHERE owner_user_id IN ({$userIn})", $userIds,
        "DELETE FROM family_circles WHERE owner_user_id IN ({$userIn})", $userIds);

    $add('Identity links of pruned accounts',
        "SELECT COUNT(*) FROM user_identities WHERE user_id IN ({$userIn})", $userIds,
        "DELETE FROM user_identities WHERE user_id IN ({$userIn})", $userIds);
}

if ($wishletIn !== null) {
    $add('Pruned wishlets',
        "SELECT COUNT(*) FROM wishlets WHERE id IN ({$wishletIn})", $wishletIds,
        "DELETE FROM wishlets WHERE id IN ({$wishletIn})", $wishletIds);
}

if ($userIn !== null) {
    $add('Pruned accounts',
        "SELECT COUNT(*) FROM users WHERE id IN ({$userIn})", $userIds,
        "DELETE FROM users WHERE id IN ({$userIn})", $userIds);
}

$add('Live verification tokens on surviving accounts',
    'SELECT COUNT(*) FROM users WHERE verification_token IS NOT NULL', [],
    'UPDATE users SET verification_token = NULL WHERE verification_token IS NOT NULL', []);

/* ---------------------------------------------------------------- report */

echo "Wishlet prune — " . ($apply ? 'APPLYING' : 'dry run, nothing is changed') . "\n\n";

echo 'Wishlets: ' . ($wishlets === []
    ? "none\n"
    : implode(', ', array_map(static fn(array $w): string => "#{$w['id']} {$w['name']}", $wishlets)) . "\n");

echo 'Accounts: ' . ($users === []
    ? "none\n"
    : implode(', ', array_map(static fn(array $u): string => "#{$u['id']} {$u['email']}", $users)) . "\n");

if ($blocked !== []) {
    echo "\nGuard overridden with --force:\n";
    foreach ($blocked as $line) {
        echo "  ! {$line}\n";
    }
}

echo "\n";
printf("  %-64s %6s\n", 'STEP', 'ROWS');
foreach ($steps as $step) {
    printf("  %-64s %6d\n", $step['label'], $step['count']);
}

if (!$apply) {
    echo "\nNothing was deleted. Re-run with --apply to commit.\n";
    exit(0);
}

/* ----------------------------------------------------------------- apply */

$pdo->beginTransaction();
try {
    foreach ($steps as $step) {
        $stmt = $pdo->prepare($step['sql']);
        $stmt->execute($step['params']);
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "\nFailed, rolled back — nothing was deleted.\n" . $e->getMessage() . "\n");
    exit(1);
}

echo "\nDone. Remaining:\n";
foreach (['users', 'wishlets', 'wishlist_items', 'wishlet_invites', 'family_circles', 'family_members'] as $table) {
    printf("  %-20s %d\n", $table, (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn());
}

echo "\nAccounts still present:\n";
$rows = $pdo->query('SELECT id, first_name, last_name, email, account_type FROM users ORDER BY id')
    ->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $u) {
    $who = trim($u['first_name'] . ' ' . $u['last_name']);
    printf("  #%-3d %-22s %-34s %s\n", $u['id'], $who, $u['email'] ?? '(no email)', $u['account_type']);
}
