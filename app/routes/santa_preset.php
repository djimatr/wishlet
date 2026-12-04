<?php
// app/routes/santa_preset.php — POST /wishlist/{id}/santa/presets
//
// Bulk exclusion rules that are tedious to tick by hand. Only rules the data can
// actually derive live here — "couples" is deliberately absent, because nothing
// in the schema knows which two people are a couple, and guessing from surnames
// would quietly produce wrong draws.
//
//   kids_adults : every child ↔ every adult, both directions
//   clear       : remove every rule for this group

csrf_verify();

$wishletId = (int) $routeParams['id'];
$userId    = (int) $_SESSION['user_id'];

$wishlet = santa_owned_wishlet($pdo, $wishletId, $userId);
if ($wishlet === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

$back    = url('santa.view', ['id' => $wishletId]);
$preset  = (string) ($_POST['preset'] ?? '');

if ($preset === 'clear') {
    $pdo->prepare('DELETE FROM santa_exclusions WHERE wishlet_id = ?')->execute([$wishletId]);
    santa_flash('ok', 'All rules cleared.');
    header('Location: ' . $back);
    exit;
}

if ($preset === 'kids_adults') {
    $kids   = [];
    $adults = [];

    foreach (santa_participants($pdo, $wishletId, $userId) as $participant) {
        if (($participant['account_type'] ?? 'adult') === 'child') {
            $kids[] = (int) $participant['id'];
        } else {
            $adults[] = (int) $participant['id'];
        }
    }

    // One adult and two children cannot work: the children may only draw each
    // other, which leaves the adult with nobody. Say so instead of letting the
    // draw fail with a riddle.
    if (count($kids) < 2 || count($adults) < 2) {
        santa_flash(
            'error',
            'That rule needs at least two children and two adults in the draw. '
            . 'With fewer, someone is left with nobody to draw.'
        );
        header('Location: ' . $back);
        exit;
    }

    $added = 0;
    foreach ($kids as $kid) {
        foreach ($adults as $adult) {
            $added += santa_add_exclusion_pair($pdo, $wishletId, $kid, $adult);
        }
    }

    santa_flash(
        'ok',
        $added === 0
            ? 'Children and adults were already separated by your rules.'
            : 'Added ' . $added . ' rule' . ($added === 1 ? '' : 's')
                . ' — children draw children, adults draw adults.'
    );

    header('Location: ' . $back);
    exit;
}

santa_flash('error', 'Unknown rule.');
header('Location: ' . $back);
exit;
