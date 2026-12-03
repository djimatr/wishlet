<?php
// app/routes/trash.php — GET /trash

$userId   = (int) $_SESSION['user_id'];
$userName = $_SESSION['first_name'] ?? 'Friend';

// Deleted items, with their group info so the view can explain what will happen
// when an item whose group was also deleted is restored.
$itemsStmt = $pdo->prepare(
    'SELECT wi.id, wi.item_name, wi.product_url, wi.image_url, wi.price,
            wi.wishlet_id, wi.deleted_at,
            w.name AS wishlet_name, w.deleted_at AS wishlet_deleted_at
     FROM wishlist_items wi
     LEFT JOIN wishlets w ON w.id = wi.wishlet_id AND w.user_id = ?
     WHERE wi.user_id = ? AND wi.deleted_at IS NOT NULL
     ORDER BY wi.deleted_at DESC, wi.id DESC'
);
$itemsStmt->execute([$userId, $userId]);
$deletedItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

$groupsStmt = $pdo->prepare(
    'SELECT id, name, event_type, event_date, deleted_at
     FROM wishlets
     WHERE user_id = ? AND deleted_at IS NOT NULL
     ORDER BY deleted_at DESC, id DESC'
);
$groupsStmt->execute([$userId]);
$deletedGroups = $groupsStmt->fetchAll(PDO::FETCH_ASSOC);

// The shared nav shows a live count, so it needs the same number as elsewhere.
$countStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL'
);
$countStmt->execute([$userId]);
$wishlistCount = (int) $countStmt->fetchColumn();

require view('trash.php');
