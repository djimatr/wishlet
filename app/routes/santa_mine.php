<?php
// app/routes/santa_mine.php — GET /santa (participant's own assignments)

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    santa_assignment_sql() . ' WHERE a.giver_user_id = ? ORDER BY a.drawn_at DESC, a.id DESC'
);
$stmt->execute([$userId]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// One label map per group, so a recipient is identified the same way the email
// named them — including the disambiguation when two people share a name.
$labelsByAssignment = [];
$labelCache         = [];

foreach ($assignments as $assignment) {
    $wishletId = (int) $assignment['wishlet_id'];

    if (!isset($labelCache[$wishletId])) {
        $labelCache[$wishletId] = person_labels(
            santa_participants($pdo, $wishletId, (int) $assignment['owner_id'])
        );
    }

    $labelsByAssignment[(int) $assignment['id']] = $labelCache[$wishletId][(int) $assignment['receiver_user_id']]
        ?? santa_name([
            'first_name' => $assignment['receiver_first'],
            'last_name'  => $assignment['receiver_last'],
        ]);
}

$userName = $_SESSION['first_name'] ?? 'Friend';
$stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL');
$stmtCount->execute([$userId]);
$wishlistCount = (int) $stmtCount->fetchColumn();

require view('santa_mine.php');
