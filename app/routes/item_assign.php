<?php
// app/routes/item_assign.php — POST /wishlist-items/{id}/assign

csrf_verify();

$userId = (int) $_SESSION['user_id'];
$itemId = (int) $routeParams['id'];
$rawTargetWishletId = trim((string) ($_POST['wishlet_id'] ?? ''));

if ($rawTargetWishletId !== '' && ctype_digit($rawTargetWishletId) && (int) $rawTargetWishletId > 0) {
    $targetWishletId = (int) $rawTargetWishletId;

   // 1. Ownership check — block assigning into a deleted group
    $wishletCheck = $pdo->prepare(
        'SELECT id FROM wishlets WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1'
    );
    $wishletCheck->execute([$targetWishletId, $userId]);

    if ($wishletCheck->fetchColumn() !== false) {
        $updateStmt = $pdo->prepare(
            'UPDATE wishlist_items SET wishlet_id = ? WHERE id = ? AND user_id = ?'
        );
        $updateStmt->execute([$targetWishletId, $itemId, $userId]);
    }
}

// If triggered from /unassigned, redirect back there
$referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
if (strpos($referer, '/unassigned') !== false) {
    header('Location: ' . url('unassigned'));
    exit;
}

// Otherwise return the updated #wishlist-items partial for the home dashboard
$isUnassignedFilter = true;
$selectedWishletId  = null;

$itemsStmt = $pdo->prepare(
    'SELECT id, item_name, product_url
     FROM wishlist_items
     WHERE user_id = ? AND (wishlet_id IS NULL OR wishlet_id = 0) AND deleted_at IS NULL
     ORDER BY id DESC'
);
$itemsStmt->execute([$userId]);
$wishlistItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
$wishlistCount = count($wishlistItems);

// 2. Wishlets re-fetch for the dashboard partial
$wishletsStmt = $pdo->prepare(
    'SELECT id, name FROM wishlets WHERE user_id = ? AND deleted_at IS NULL ORDER BY name ASC'
);
$wishletsStmt->execute([$userId]);
$userWishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

echo '<ul id="wishlist-items" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">';
require view('partials/home_wishlist_items.php');
echo '</ul>';
echo '<span id="wishlist-count" hx-swap-oob="true" class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">'
    . (int) $wishlistCount
    . '</span>';
exit;