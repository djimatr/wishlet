<?php
// app/routes/wishlet_share.php — POST /wishlets/{id}/share (rotate link)

csrf_verify();

$wishletId = (int) $routeParams['id'];
$userId    = (int) $_SESSION['user_id'];

$own = $pdo->prepare(
    'SELECT id FROM wishlets WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1'
);
$own->execute([$wishletId, $userId]);
if ($own->fetchColumn() === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

if (($_POST['action'] ?? '') === 'rotate') {
    // Revoke the current link invite; the group view creates a fresh one
    $revoke = $pdo->prepare(
        "UPDATE wishlet_invites SET status = 'revoked'
         WHERE wishlet_id = ? AND email IS NULL AND status <> 'revoked'"
    );
    $revoke->execute([$wishletId]);
}

header('Location: ' . url('wishlet.view', ['id' => $wishletId]));
exit;