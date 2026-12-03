<?php
// app/routes/item_restore.php — POST /wishlist-items/{id}/restore

csrf_verify();

$itemId = (int) $routeParams['id'];
$userId = (int) $_SESSION['user_id'];

// Only the owner's deleted item is restorable. This also stops a stray CSRF
// token replay from touching an already-live row.
$find = $pdo->prepare(
    'SELECT item_name, wishlet_id
     FROM wishlist_items
     WHERE id = ? AND user_id = ? AND deleted_at IS NOT NULL
     LIMIT 1'
);
$find->execute([$itemId, $userId]);
$row = $find->fetch(PDO::FETCH_ASSOC);

if ($row === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

// A deleted item can still point at a group that was deleted later. Put it in
// Unassigned rather than restoring it into an invisible group.
$parentLive = false;
if ($row['wishlet_id'] !== null) {
    $parent = $pdo->prepare(
        'SELECT id FROM wishlets
         WHERE id = ? AND user_id = ? AND deleted_at IS NULL
         LIMIT 1'
    );
    $parent->execute([(int) $row['wishlet_id'], $userId]);
    $parentLive = $parent->fetchColumn() !== false;
}

$restore = $pdo->prepare(
    'UPDATE wishlist_items
     SET deleted_at = NULL, wishlet_id = ?
     WHERE id = ? AND user_id = ? AND deleted_at IS NOT NULL'
);
$restore->execute([$parentLive ? (int) $row['wishlet_id'] : null, $itemId, $userId]);

$_SESSION['trash_flash'] = [
    'kind'  => 'item',
    'name'  => (string) $row['item_name'],
    'moved' => $row['wishlet_id'] !== null && !$parentLive,
];

header('Location: ' . url('trash'));
exit;
