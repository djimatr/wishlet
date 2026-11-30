<?php
// app/routes/item_delete.php — POST /wishlist-items/{id}

$itemId = (int) $routeParams['id'];
$userId = (int) $_SESSION['user_id'];

$delStmt = $pdo->prepare('DELETE FROM wishlist_items WHERE id = ? AND user_id = ?');
$delStmt->execute([$itemId, $userId]);

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ?');
$countStmt->execute([$userId]);
$wishlistCount = (int) $countStmt->fetchColumn();

if ($wishlistCount === 0) {
    echo '<ul id="wishlist-items" hx-swap-oob="true" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">'
        . '<li id="wishlist-empty-state" class="text-slate-400 text-sm italic py-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">No custom items added yet. Use the form or bookmarklet above!</li>'
        . '</ul>';
}

echo '<span id="wishlist-count" hx-swap-oob="true" class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">'
    . $wishlistCount
    . '</span>';
exit;