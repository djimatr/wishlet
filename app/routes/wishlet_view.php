<?php
// app/routes/wishlet_view.php — GET /wishlist/{id}

$wishletId = (int) $routeParams['id'];
$userId    = (int) $_SESSION['user_id'];
$base      = appBasePath();

// Fetch the group — ownership is enforced by the WHERE clause
$stmtWishlet = $pdo->prepare(
    'SELECT w.id, w.name, w.event_type, w.event_date, w.created_at,
            et.label AS event_type_label
     FROM wishlets w
     LEFT JOIN event_types et ON et.slug = w.event_type
     WHERE w.id = ? AND w.user_id = ?
     LIMIT 1'
);
$stmtWishlet->execute([$wishletId, $userId]);
$wishlet = $stmtWishlet->fetch(PDO::FETCH_ASSOC);

if (!$wishlet) {
    http_response_code(404);
    require view('404.php');
    return;
}

// All items in this group, newest first
$stmtItems = $pdo->prepare(
    'SELECT id, item_name, product_url, image_url, price, created_at
     FROM wishlist_items
     WHERE user_id = ? AND wishlet_id = ? AND deleted_at IS NULL
     ORDER BY id DESC'
);
$stmtItems->execute([$userId, $wishletId]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// All the caller's groups — needed by the assign dropdown in the edit form
$wishletsStmt = $pdo->prepare('SELECT id, name FROM wishlets WHERE user_id = ? ORDER BY name ASC');
$wishletsStmt->execute([$userId]);
$wishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

// Invitations for this group — the funnel: sent (created_at) → opened (accepted_at)
// → reserved (claimed_count). Link-style rows (email IS NULL) are the public share
// link, not an invitation to a person, so they are excluded here.
$invitesStmt = $pdo->prepare(
    'SELECT i.id, i.email, i.status, i.created_at, i.accepted_at, i.invited_user_id,
            u.email AS accepted_by_email,
            (SELECT COUNT(*) FROM wishlist_items wi
              WHERE wi.wishlet_id = i.wishlet_id
                AND wi.claimed_by = i.invited_user_id
                AND wi.deleted_at IS NULL) AS claimed_count
     FROM wishlet_invites i
     LEFT JOIN users u ON u.id = i.invited_user_id
     WHERE i.wishlet_id = ? AND i.email IS NOT NULL
     ORDER BY i.created_at DESC, i.id DESC'
);
$invitesStmt->execute([$wishletId]);
$invites = $invitesStmt->fetchAll(PDO::FETCH_ASSOC);

// Nav badge
$stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL');
$stmtCount->execute([$userId]);
$wishlistCount = (int) $stmtCount->fetchColumn();
$userName      = $_SESSION['first_name'] ?? 'Friend';

// Share link token — create lazily so the link is stable
$stmtToken = $pdo->prepare(
    "SELECT token FROM wishlet_invites
     WHERE wishlet_id = ? AND email IS NULL AND status <> 'revoked'
     LIMIT 1"
);
$stmtToken->execute([$wishletId]);
$shareToken = $stmtToken->fetchColumn();
if ($shareToken === false) {
    $shareToken = bin2hex(random_bytes(16));
    $insToken = $pdo->prepare(
        "INSERT INTO wishlet_invites (wishlet_id, token, status) VALUES (?, ?, 'pending')"
    );
    $insToken->execute([$wishletId, $shareToken]);
}

$shareUrl = absoluteUrl(appBasePath() . '/w/' . $shareToken);

require view('wishlet_view.php');