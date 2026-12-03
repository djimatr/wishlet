<?php
// app/routes/wishlet_invite.php — POST /wishlets/{id}/invite
//
// Emails one person a link to this group. The row lands in wishlet_invites with
// an email set, which is what distinguishes it from the group's public share
// link (email IS NULL) — see wishlet_share.php for the rotate side of that.

csrf_verify();

$wishletId = (int) ($routeParams['id'] ?? 0);
$userId    = (int) $_SESSION['user_id'];

$own = $pdo->prepare(
    'SELECT id, name FROM wishlets WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1'
);
$own->execute([$wishletId, $userId]);
$wishlet = $own->fetch(PDO::FETCH_ASSOC);

if (!$wishlet) {
    http_response_code(404);
    require view('404.php');
    return;
}

$back = url('wishlet.view', ['id' => $wishletId]);

// Accepts one address or a batch. The form posts email[] (one field per address),
// but a plain comma/newline string still works — so a no-JS submit, an older
// cached form, or a hand-made request all behave the same. Parsing lives on the
// server because the browser can't be trusted to define what a valid address is.
$raw = $_POST['email'] ?? '';
if (is_array($raw)) {
    $raw = implode(',', array_map(static fn($v) => (string) $v, $raw));
}
$parts = preg_split('/[\s,;]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

$me = $pdo->prepare('SELECT email FROM users WHERE id = ?');
$me->execute([$userId]);
$ownerEmail = strtolower((string) $me->fetchColumn());

$seen          = [];
$valid         = [];
$invalidList   = [];
$selfList      = [];
$overCap       = 0;
$cap           = 10;   // one POST should not be able to mail a hundred people

foreach ($parts as $part) {
    $candidate = strtolower(trim($part));
    if ($candidate === '' || isset($seen[$candidate])) {
        continue;
    }
    $seen[$candidate] = true;

    if (!filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
        $invalidList[] = $candidate;
        continue;
    }
    if ($candidate === $ownerEmail) {
        $selfList[] = $candidate;
        continue;
    }
    if (count($valid) >= $cap) {
        $overCap++;
        continue;
    }
    $valid[] = $candidate;
}

// Feedback goes through a one-shot session flash, not the query string: the point
// is to name WHICH addresses were skipped, and addresses do not belong in a URL
// (browser history, referrers, logs). Shape is read and cleared by wishlet_view.
$_SESSION['invite_flash'] = [
    'sent'    => 0,
    'fail'    => 0,
    'invalid' => array_slice($invalidList, 0, 5),
    'self'    => array_slice($selfList, 0, 5),
    'over'    => $overCap,
    'empty'   => $parts === [],
];

if (!$valid) {
    header('Location: ' . $back);
    exit;
}

// Reuse a live invitation to the same address instead of piling up tokens
$existing = $pdo->prepare(
    "SELECT token FROM wishlet_invites
     WHERE wishlet_id = ? AND email = ? AND status IN ('pending', 'accepted')
     LIMIT 1"
);
$insert = $pdo->prepare(
    "INSERT INTO wishlet_invites (wishlet_id, token, email, status) VALUES (?, ?, ?, 'pending')"
);

$ownerName = (string) ($_SESSION['first_name'] ?? 'A friend');
$listName  = (string) $wishlet['name'];
$sentCount = 0;
$failCount = 0;

foreach ($valid as $email) {
    $existing->execute([$wishletId, $email]);
    $token = $existing->fetchColumn();

    if ($token === false) {
        $token = bin2hex(random_bytes(16));
        $insert->execute([$wishletId, $token, $email]);
    }

    $inviteUrl = absoluteUrl(url('shared.view', ['token' => $token]));

    $ok = send_mail(
        $email,
        '',
        $ownerName . ' invited you to "' . $listName . '"',
        '<p style="font-family:sans-serif">' . htmlspecialchars($ownerName, ENT_QUOTES, 'UTF-8')
        . ' invited you to the wishlet <strong>' . htmlspecialchars($listName, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
        . '<p style="font-family:sans-serif"><a href="' . htmlspecialchars($inviteUrl, ENT_QUOTES, 'UTF-8') . '">View the list</a></p>'
        . '<p style="font-family:sans-serif;color:#64748b;font-size:13px">No account needed to look. You\'ll sign in only if you reserve a gift.</p>'
    );

    $ok ? $sentCount++ : $failCount++;
}

// Report back through the flash, with counts and the addresses that were skipped
$_SESSION['invite_flash'] = [
    'sent'    => $sentCount,
    'fail'    => $failCount,
    'invalid' => array_slice($invalidList, 0, 5),
    'self'    => array_slice($selfList, 0, 5),
    'over'    => $overCap,
    'empty'   => false,
];

header('Location: ' . $back);
exit;
