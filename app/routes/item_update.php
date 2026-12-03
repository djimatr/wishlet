<?php
// app/routes/item_update.php — POST /wishlist-items/{id}/update

csrf_verify();

$itemId = (int) $routeParams['id'];
$userId = (int) $_SESSION['user_id'];

$name   = trim((string) ($_POST['item_name'] ?? ''));
$price  = trim((string) ($_POST['price'] ?? ''));
$rawGid = trim((string) ($_POST['wishlet_id'] ?? ''));
$newGid = null;   // NULL = back to the Unassigned inbox

if ($name === '') {
    http_response_code(422);
    exit('Item name cannot be empty.');
}

// Item must exist and belong to the caller
$check = $pdo->prepare('SELECT wishlet_id FROM wishlist_items WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
$check->execute([$itemId, $userId]);
if ($check->fetchColumn() === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

// Target group (if given) must belong to the caller too
if ($rawGid !== '' && ctype_digit($rawGid) && (int) $rawGid > 0) {
    $own = $pdo->prepare('SELECT id FROM wishlets WHERE id = ? AND user_id = ? LIMIT 1');
    $own->execute([(int) $rawGid, $userId]);
    if ($own->fetchColumn() === false) {
        http_response_code(403);
        exit;
    }
    $newGid = (int) $rawGid;
}

$upd = $pdo->prepare(
    'UPDATE wishlist_items SET item_name = ?, price = ?, wishlet_id = ? WHERE id = ? AND user_id = ?'
);
$upd->execute([
    mb_substr($name, 0, 200),
    $price !== '' ? $price : null,
    $newGid,
    $itemId,
    $userId,
]);

// Return to the group page they came from (fallback: dashboard)
$referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
if (preg_match('#/wishlist/(\d+)(?:[?#]|$)#', $referer, $m)) {
    header('Location: ' . url('wishlet.view', ['id' => $m[1]]));
} else {
    header('Location: ' . url('dashboard'));
}
exit;