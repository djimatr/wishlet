<?php
// app/routes/santa_exclusions.php — POST /wishlist/{id}/santa/exclusions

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
$allowed = [];
foreach ($participants as $p) {
    $allowed[(int) $p['id']] = true;
}

$pdo->prepare('DELETE FROM santa_exclusions WHERE wishlet_id = ?')->execute([$wishletId]);
$ins = $pdo->prepare(
    'INSERT IGNORE INTO santa_exclusions
        (wishlet_id, user_id, excluded_user_id, created_at)
     VALUES (?, ?, ?, NOW())'
);

$posted   = $_POST['exclude'] ?? [];
$pairKeys = [];
if (is_array($posted)) {
    foreach ($posted as $giverRaw => $targets) {
        $giver = (int) $giverRaw;
        if (!isset($allowed[$giver]) || !is_array($targets)) {
            continue;
        }
        foreach ($targets as $targetRaw) {
            $target = (int) $targetRaw;
            if (!isset($allowed[$target]) || $target === $giver) {
                continue;
            }
            $key = min($giver, $target) . '-' . max($giver, $target);
            if (isset($pairKeys[$key])) {
                continue; // the UI shows each pair on both rows
            }
            $pairKeys[$key] = true;
            // Mutual: one tick blocks both directions.
            $ins->execute([$wishletId, $giver, $target]);
            $ins->execute([$wishletId, $target, $giver]);
        }
    }
}

$pairs = count($pairKeys);
santa_flash('ok', $pairs === 0
    ? 'Exclusions cleared — anyone can draw anyone (except themselves).'
    : $pairs . ' excluded pair' . ($pairs === 1 ? '' : 's') . ' saved. Both directions are blocked.');

header('Location: ' . url('santa.view', ['id' => $wishletId]));
exit;
