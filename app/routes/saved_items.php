<?php
// app/routes/saved_items.php — GET /wishlist

$userId   = $_SESSION['user_id'];
$userName = $_SESSION['first_name'] ?? 'Friend';

// 1. Total count for the navbar badge
$stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL');
$stmtCount->execute([$userId]);
$wishlistCount = $stmtCount->fetchColumn();

// 2. Custom user wishlist items
$stmtCustom = $pdo->prepare('SELECT * FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC');
$stmtCustom->execute([$userId]);
$customItems = $stmtCustom->fetchAll();

// 3. Catalog products currently in this user's wishlist
$stmtCatalog = $pdo->prepare("
    SELECT p.* FROM products p
    JOIN wishlist w ON w.product_id = p.id
    WHERE w.user_id = ?
");
$stmtCatalog->execute([$userId]);
$catalogItems = $stmtCatalog->fetchAll();

require view('wishlist.php');