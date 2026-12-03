<?php
// app/routes/wishlet_invite.php — POST /wishlets/{id}/invite
//
// Emails one person a link to this group. The row lands in wishlet_invites with
// an email set, which is what distinguishes it from the group's public share
// link (email IS NULL) — see wishlet_share.php for the rotate side of that.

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

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ' . $back . '?invite=invalid');
    exit;
}

// Don't invite yourself — the owner already has the list
$me = $pdo->prepare('SELECT email FROM users WHERE id = ?');
$me->execute([$userId]);
if (strtolower((string) $me->fetchColumn()) === $email) {
    header('Location: ' . $back . '?invite=self');
    exit;
}

// Reuse a live invitation to the same address instead of piling up tokens
$existing = $pdo->prepare(
    "SELECT token FROM wishlet_invites
     WHERE wishlet_id = ? AND email = ? AND status IN ('pending', 'accepted')
     LIMIT 1"
);
$existing->execute([$wishletId, $email]);
$token = $existing->fetchColumn();

if ($token === false) {
    $token = bin2hex(random_bytes(16));
    $ins = $pdo->prepare(
        "INSERT INTO wishlet_invites (wishlet_id, token, email, status) VALUES (?, ?, ?, 'pending')"
    );
    $ins->execute([$wishletId, $token, $email]);
}

$ownerName = (string) ($_SESSION['first_name'] ?? 'A friend');
$listName  = (string) $wishlet['name'];
$inviteUrl = absoluteUrl(url('shared.view', ['token' => $token]));

$sent = send_mail(
    $email,
    '',
    $ownerName . ' invited you to "' . $listName . '"',
    '<p style="font-family:sans-serif">' . htmlspecialchars($ownerName, ENT_QUOTES, 'UTF-8')
    . ' invited you to the wishlet <strong>' . htmlspecialchars($listName, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
    . '<p style="font-family:sans-serif"><a href="' . htmlspecialchars($inviteUrl, ENT_QUOTES, 'UTF-8') . '">View the list</a></p>'
    . '<p style="font-family:sans-serif;color:#64748b;font-size:13px">No account needed to look. You\'ll sign in only if you reserve a gift.</p>'
);

header('Location: ' . $back . '?invite=' . ($sent ? 'sent' : 'mailfail'));
exit;
