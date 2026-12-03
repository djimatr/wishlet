<?php
// app/routes/item_delete.php — POST /wishlist-items/{id} (soft delete)

csrf_verify();

$itemId = (int) $routeParams['id'];
$userId = (int) $_SESSION['user_id'];

$delStmt = $pdo->prepare(
    'UPDATE wishlist_items
     SET deleted_at = NOW()
     WHERE id = ? AND user_id = ? AND deleted_at IS NULL'
);
$delStmt->execute([$itemId, $userId]);

$countStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL'
);
$countStmt->execute([$userId]);
$wishlistCount = (int) $countStmt->fetchColumn();

// Plain browser POST (group-page modal): redirect back to where they came from.
if (empty($_SERVER['HTTP_HX_REQUEST'])) {
    $returnTo = null;

    // 1) Explicit return_to posted from the modal form (preferred)
    $rawReturnTo = trim((string) ($_POST['return_to'] ?? ''));
    if ($rawReturnTo !== '' && ctype_digit($rawReturnTo)) {
        $own = $pdo->prepare('SELECT id FROM wishlets WHERE id = ? AND user_id = ? LIMIT 1');
        $own->execute([(int) $rawReturnTo, $userId]);
        if ($own->fetchColumn() !== false) {
            $returnTo = (int) $rawReturnTo;
        }
    }

    // 2) Fall back to parsing /wishlist/{id} out of the referer
    if ($returnTo === null) {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if (preg_match('#/wishlist/(\d+)(?:[?#]|$)#', $referer, $m)) {
            $returnTo = (int) $m[1];
        }
    }

    if ($returnTo !== null) {
        header('Location: ' . url('wishlet.view', ['id' => $returnTo]));
    } else {
        header('Location: ' . url('dashboard'));
    }
    exit;
}

// HTMX request (dashboard modal): return OOB fragments to swap.
if ($wishlistCount === 0) {
    echo '<ul id="wishlist-items" hx-swap-oob="true" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">'
        . '<li id="wishlist-empty-state" class="text-slate-400 text-sm italic py-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">No custom items added yet. Use the form or bookmarklet above!</li>'
        . '</ul>';
}

echo '<span id="wishlist-count" hx-swap-oob="true" class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">'
    . $wishlistCount
    . '</span>';
exit;