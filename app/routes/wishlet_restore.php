<?php
// app/routes/wishlet_restore.php — POST /wishlets/{id}/restore

csrf_verify();

$wishletId = (int) $routeParams['id'];
$userId    = (int) $_SESSION['user_id'];

$find = $pdo->prepare(
    'SELECT name FROM wishlets
     WHERE id = ? AND user_id = ? AND deleted_at IS NOT NULL
     LIMIT 1'
);
$find->execute([$wishletId, $userId]);
$name = $find->fetchColumn();

if ($name === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

// Items in a group were relocated when the group was deleted, so restoring the
// group does not drag them back — they stay wherever the user put them.
$restore = $pdo->prepare(
    'UPDATE wishlets
     SET deleted_at = NULL
     WHERE id = ? AND user_id = ? AND deleted_at IS NOT NULL'
);
$restore->execute([$wishletId, $userId]);

$_SESSION['trash_flash'] = ['kind' => 'group', 'name' => (string) $name];

header('Location: ' . url('trash'));
exit;
