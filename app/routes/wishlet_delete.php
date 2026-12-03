<?php
// app/routes/wishlet_delete.php — POST /wishlets/{id} (soft delete)

csrf_verify();

$wishletId = (int) $routeParams['id'];
$userId    = (int) $_SESSION['user_id'];

// Group must exist, belong to the caller, and not already be deleted
$check = $pdo->prepare(
    'SELECT id FROM wishlets WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1'
);
$check->execute([$wishletId, $userId]);
if ($check->fetchColumn() === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

// How many live items are attached?
$countStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM wishlist_items WHERE wishlet_id = ? AND deleted_at IS NULL'
);
$countStmt->execute([$wishletId]);
$itemCount = (int) $countStmt->fetchColumn();

if ($itemCount > 0) {
    // Items must be relocated before the group can be deleted.
    // move_to = ''      -> send them to the Unassigned inbox
    // move_to = <group> -> move them into another owned, live group
    $rawMoveTo = trim((string) ($_POST['move_to'] ?? 'XINVALID'));

    if ($rawMoveTo === '') {
        $upd = $pdo->prepare(
            'UPDATE wishlist_items SET wishlet_id = NULL WHERE wishlet_id = ? AND deleted_at IS NULL'
        );
        $upd->execute([$wishletId]);
    } elseif (ctype_digit($rawMoveTo) && (int) $rawMoveTo > 0 && (int) $rawMoveTo !== $wishletId) {
        $own = $pdo->prepare(
            'SELECT id FROM wishlets WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1'
        );
        $own->execute([(int) $rawMoveTo, $userId]);
        if ($own->fetchColumn() === false) {
            http_response_code(422);
            exit('Invalid destination group.');
        }
        $move = $pdo->prepare(
            'UPDATE wishlist_items SET wishlet_id = ? WHERE wishlet_id = ? AND deleted_at IS NULL'
        );
        $move->execute([(int) $rawMoveTo, $wishletId]);
    } else {
        http_response_code(422);
        exit('Choose where the items should go.');
    }
}

// Soft delete the group itself
$del = $pdo->prepare(
    'UPDATE wishlets SET deleted_at = NOW() WHERE id = ? AND user_id = ? AND deleted_at IS NULL'
);
$del->execute([$wishletId, $userId]);

// HTMX callers (dashboard cards, if wired later) get the refreshed card list
if (!empty($_SERVER['HTTP_HX_REQUEST'])) {
    $wishletsStmt = $pdo->prepare(
        'SELECT id, name, event_type, event_date
         FROM wishlets
         WHERE user_id = ? AND deleted_at IS NULL
         ORDER BY id DESC'
    );
    $wishletsStmt->execute([$userId]);
    $userWishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

    require view('partials/wishlet_list.php');
    exit;
}

// Plain form POST: the group page is gone, so always land on the dashboard
header('Location: ' . url('dashboard'));
exit;