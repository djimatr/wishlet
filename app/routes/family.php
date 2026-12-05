<?php
// app/routes/family.php — GET /family
//
// One page, three shapes: no circle yet (create one), parent (manage the roster),
// child (see the family's lists). The view decides which to draw from $isOwner
// and $circle — the handler only gathers.

$userId   = (int) $_SESSION['user_id'];
$userName = $_SESSION['first_name'] ?? 'Friend';

$circle  = family_circle_for($pdo, $userId);
$isOwner = $circle !== null && (int) $circle['owner_user_id'] === $userId;

$members     = [];
$lists       = [];
$pinCount    = 0;

if ($circle !== null) {
    $members = family_members($pdo, (int) $circle['id']);

    $lists = family_lists($pdo, array_map(static fn($m) => (int) $m['user_id'], $members));

    // Everyone else's lists are opened through the group's public token (the same
    // read-only view a guest gets, which is also where a signed-in family member
    // can reserve a gift). Your own lists keep the owner view with its edit tools.
    foreach ($lists as $ownerId => $rows) {
        if ((int) $ownerId === $userId) {
            continue;
        }
        foreach ($rows as $index => $row) {
            $lists[$ownerId][$index]['share_token'] = wishlet_share_token($pdo, (int) $row['id']);
        }
    }

    // Everyone who signs in with a PIN, regardless of the label they carry.
    foreach ($members as $member) {
        if ($member['role'] !== 'parent') {
            $pinCount++;
        }
    }
}

// One-shot feedback from the POST handlers (created / added / renamed / PIN reset)
$flash = $_SESSION['family_flash'] ?? null;
unset($_SESSION['family_flash']);

// The shared nav shows a live item count
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL');
$countStmt->execute([$userId]);
$wishlistCount = (int) $countStmt->fetchColumn();

$signInUrl  = absoluteUrl(url('family.signin'));
$signInCode = $circle !== null ? family_format_code((string) $circle['join_code']) : '';

require view('family.php');
