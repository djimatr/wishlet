<?php
// app/routes/unassigned.php — GET /unassigned

$userId   = (int) $_SESSION['user_id'];
$userName = $_SESSION['first_name'] ?? 'Friend';
$base     = appBasePath();

$itemsStmt = $pdo->prepare(
    'SELECT id, item_name, product_url
     FROM wishlist_items
     WHERE user_id = ? AND (wishlet_id IS NULL OR wishlet_id = 0) AND deleted_at IS NULL
     ORDER BY id DESC'
);
$itemsStmt->execute([$userId]);
$wishlistItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

$wishletsStmt = $pdo->prepare(
    'SELECT id, name, event_type, event_date
     FROM wishlets
     WHERE user_id = ? AND deleted_at IS NULL
     ORDER BY name ASC'
);
$wishletsStmt->execute([$userId]);
$userWishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

require view('unassigned.php');