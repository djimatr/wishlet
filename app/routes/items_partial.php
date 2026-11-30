<?php
// app/routes/items_partial.php — GET /wishlist-items-partial

$userId = (int) $_SESSION['user_id'];
$rawWishletId = trim((string) ($_GET['wishlet_id'] ?? ''));
$selectedWishletId  = null;
$isUnassignedFilter = false;
$wishlistItems      = [];

if ($rawWishletId === '' || strtolower($rawWishletId) === 'unassigned') {
    $isUnassignedFilter = true;
    $stmt = $pdo->prepare(
        'SELECT id, item_name, product_url
         FROM wishlist_items
         WHERE user_id = ? AND wishlet_id IS NULL AND deleted_at IS NULL
         ORDER BY id DESC'
    );
    $stmt->execute([$userId]);
    $wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif (ctype_digit($rawWishletId) && (int) $rawWishletId > 0) {
    $candidateId = (int) $rawWishletId;
    // 1. Ownership check for the clicked group card
    $checkStmt = $pdo->prepare(
        'SELECT id FROM wishlets WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1'
    );
    $checkStmt->execute([$candidateId, $userId]);
    $ownedId = $checkStmt->fetchColumn();
    if ($ownedId !== false) {
        $selectedWishletId = (int) $ownedId;
        // 2. The JOIN branch — MUST qualify both deleted_at columns
        $stmt = $pdo->prepare(
            'SELECT wi.id, wi.item_name, wi.product_url
            FROM wishlist_items wi
            INNER JOIN wishlets w ON w.id = wi.wishlet_id
            WHERE wi.user_id = ? AND w.user_id = ? AND wi.wishlet_id = ?
            AND wi.deleted_at IS NULL AND w.deleted_at IS NULL
            ORDER BY wi.id DESC'
        );
        $stmt->execute([$userId, $userId, $selectedWishletId]);
        $wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$wishlistCount = count($wishlistItems);

echo '<ul id="wishlist-items" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">';
require view('partials/home_wishlist_items.php');
echo '</ul>';
echo '<span id="wishlist-count" hx-swap-oob="true" class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">'
    . (int) $wishlistCount
    . '</span>';
exit;