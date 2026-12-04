<?php
// app/routes/santa_players.php — POST /wishlist/{id}/santa/players
//
// Sets the hand-picked players for this group's draw (family children, who have
// no email and can never accept an invite). The owner and accepted invitees stay
// implicit — see santa_participants().
//
// The ids arrive from checkboxes, so they are re-checked against the organizer's
// own family roster: a tampered POST can only ever add people the organizer could
// have ticked anyway.

csrf_verify();

$wishletId = (int) $routeParams['id'];
$userId    = (int) $_SESSION['user_id'];

$wishlet = santa_owned_wishlet($pdo, $wishletId, $userId);
if ($wishlet === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

$allowed = [];
foreach (santa_family_candidates($pdo, $userId) as $candidate) {
    $allowed[(int) $candidate['id']] = true;
}

$requested = $_POST['players'] ?? [];
if (!is_array($requested)) {
    $requested = [];
}

$chosen = [];
foreach ($requested as $id) {
    $id = (int) $id;
    if (isset($allowed[$id])) {
        $chosen[] = $id;
    }
}

$added = santa_set_extra_players($pdo, $wishletId, $chosen);

if ($added === 0) {
    santa_flash('ok', 'Family players cleared — the draw is you plus accepted invitees again.');
} else {
    santa_flash(
        'ok',
        $added . ' family member' . ($added === 1 ? '' : 's') . ' added to the draw. Press Run the draw to include them.'
    );
}

header('Location: ' . url('santa.view', ['id' => $wishletId]));
exit;
