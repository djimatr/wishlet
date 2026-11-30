<?php
// app/routes/test_nav.php — GET /test-nav
$userName      = $_SESSION['first_name'] ?? 'Friend';
$wishlistCount = 0;
if (isset($_SESSION['user_id'], $pdo)) {
    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL');
    $stmtCount->execute([(int) $_SESSION['user_id']]);
    $wishlistCount = (int) $stmtCount->fetchColumn();
}
require view('test-nav.php');
exit;