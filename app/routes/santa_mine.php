<?php
// app/routes/santa_mine.php — GET /santa (participant's own assignments)

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    santa_assignment_sql() . ' WHERE a.giver_user_id = ? ORDER BY a.drawn_at DESC, a.id DESC'
);
$stmt->execute([$userId]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$userName = $_SESSION['first_name'] ?? 'Friend';
$stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL');
$stmtCount->execute([$userId]);
$wishlistCount = (int) $stmtCount->fetchColumn();

require view('santa_mine.php');
