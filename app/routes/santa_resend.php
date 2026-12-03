<?php
// app/routes/santa_resend.php — POST /santa/{id}/resend

csrf_verify();

$assignmentId = (int) $routeParams['id'];
$userId       = (int) $_SESSION['user_id'];

$own = $pdo->prepare('SELECT id FROM santa_assignments WHERE id = ? AND giver_user_id = ? LIMIT 1');
$own->execute([$assignmentId, $userId]);
if ($own->fetchColumn() === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

$ok = santa_notify_one($pdo, $assignmentId);
santa_flash(
    $ok ? 'ok' : 'error',
    $ok ? 'Assignment emailed to you again.' : 'The email could not be sent. Try again later.'
);

header('Location: ' . url('santa.mine'));
exit;
