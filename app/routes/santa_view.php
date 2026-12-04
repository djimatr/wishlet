<?php
// app/routes/santa_view.php — GET /wishlist/{id}/santa (organizer only)

$wishletId = (int) $routeParams['id'];
$userId    = (int) $_SESSION['user_id'];

$wishlet = santa_owned_wishlet($pdo, $wishletId, $userId);
if ($wishlet === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

$participants = santa_participants($pdo, $wishletId, $userId);
$exclusions   = santa_exclusions($pdo, $wishletId);

// Family children can never accept an email invite, so the organizer adds them
// here. Empty when they have no family circle — the section is then not drawn.
$familyCandidates = santa_family_candidates($pdo, $userId);
$extraPlayerIds   = santa_extra_player_ids($pdo, $wishletId);

$statusStmt = $pdo->prepare(
    'SELECT COUNT(*) AS total, SUM(notified_at IS NOT NULL) AS notified, MAX(drawn_at) AS drawn_at
     FROM santa_assignments WHERE wishlet_id = ?'
);
$statusStmt->execute([$wishletId]);
$status = $statusStmt->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'notified' => 0, 'drawn_at' => null];

$userName = $_SESSION['first_name'] ?? 'Friend';
$stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL');
$stmtCount->execute([$userId]);
$wishlistCount = (int) $stmtCount->fetchColumn();

require view('santa.php');
