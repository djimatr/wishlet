<?php
// app/routes/santa_draw.php — POST /wishlist/{id}/santa/draw

csrf_verify();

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

try {
    $mapping = santa_draw($participants, $exclusions);
} catch (RuntimeException $e) {
    santa_flash('error', $e->getMessage());
    header('Location: ' . url('santa.view', ['id' => $wishletId]));
    exit;
}

santa_save_draw($pdo, $wishletId, $mapping);
$result = santa_notify($pdo, $wishletId);

$message = 'Draw complete — ' . $result['sent'] . ' participant'
    . ($result['sent'] === 1 ? '' : 's') . ' emailed.';
if ($result['failed'] > 0) {
    $message .= ' ' . $result['failed'] . ' email' . ($result['failed'] === 1 ? '' : 's')
        . ' failed; ask them to use "Email me again" on their Santa page.';
}
santa_flash($result['failed'] > 0 ? 'warn' : 'ok', $message);

header('Location: ' . url('santa.view', ['id' => $wishletId]));
exit;
