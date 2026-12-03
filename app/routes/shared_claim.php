<?php
// app/routes/shared_claim.php — POST /w/{token}/claim/{id}

$token  = (string) ($routeParams['token'] ?? '');
$itemId = (int) ($routeParams['id'] ?? 0);

// Anonymous writes are refused by design — claims bind to a real user
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Log in to reserve gifts.');
}

// CSRF: same session token every other state-changing route uses
csrf_verify();

$userId = (int) $_SESSION['user_id'];

// Resolve token → group (same rules as shared_view: no revoked invites, no deleted groups)
$stmt = $pdo->prepare(
    'SELECT w.id, w.user_id
     FROM wishlet_invites i
     INNER JOIN wishlets w ON w.id = i.wishlet_id
     WHERE i.token = ? AND i.status IN (?, ?) AND w.deleted_at IS NULL
     LIMIT 1'
);
$stmt->execute([$token, 'pending', 'accepted']);
$wishlet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$wishlet) {
    http_response_code(404);
    require view('404.php');
    return;
}

// Elfster rule: you don't reserve gifts on your own list
if ((int) $wishlet['user_id'] === $userId) {
    http_response_code(422);
    exit('You cannot reserve gifts on your own list.');
}

// Item must belong to this group and be live
$check = $pdo->prepare(
    'SELECT id FROM wishlist_items WHERE id = ? AND wishlet_id = ? AND deleted_at IS NULL LIMIT 1'
);
$check->execute([$itemId, $wishlet['id']]);
if ($check->fetchColumn() === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

$action = (($_POST['action'] ?? 'claim') === 'unclaim') ? 'unclaim' : 'claim';

if ($action === 'unclaim') {
    // Only your own claim can be removed
    $upd = $pdo->prepare(
        'UPDATE wishlist_items SET claimed_by = NULL, claimed_at = NULL WHERE id = ? AND claimed_by = ?'
    );
    $upd->execute([$itemId, $userId]);
} else {
    // Atomic claim: only succeeds if still unclaimed (prevents double-reserve races)
    $upd = $pdo->prepare(
        'UPDATE wishlist_items SET claimed_by = ?, claimed_at = NOW()
         WHERE id = ? AND claimed_by IS NULL'
    );
    $upd->execute([$userId, $itemId]);
    if ($upd->rowCount() === 0) {
        http_response_code(409);
        exit('Someone beat you to it — that gift is already reserved.');
    }
}

// Notify the group owner (Elfster behavior) — on a real claim only.
// An unclaim frees the gift again, so "X reserved Y" would be a lie.
if ($action === 'claim' && $upd->rowCount() > 0) {
    $ownerStmt = $pdo->prepare('SELECT email, first_name FROM users WHERE id = ?');
    $ownerStmt->execute([(int) $wishlet['user_id']]);
    $owner = $ownerStmt->fetch(PDO::FETCH_ASSOC);

    if ($owner) {
        $itemStmt = $pdo->prepare('SELECT item_name FROM wishlist_items WHERE id = ?');
        $itemStmt->execute([$itemId]);
        $itemName = (string) $itemStmt->fetchColumn();

        $guestName = $_SESSION['first_name'] ?? 'A guest';
        $listUrl   = absoluteUrl(url('wishlet.view', ['id' => $wishlet['id']]));

        send_mail(
            $owner['email'],
            (string) $owner['first_name'],
            $guestName . ' reserved a gift on your list',
            '<p style="font-family:sans-serif">' . htmlspecialchars($guestName) .
            ' reserved <strong>' . htmlspecialchars($itemName) . '</strong> on your wishlet.</p>' .
            '<p style="font-family:sans-serif"><a href="' . $listUrl . '">View your list</a></p>'
        );
    }
}

// Back to the shared list
header('Location: ' . url('shared.view', ['token' => $token]));
exit;