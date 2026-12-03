<?php
// app/routes/verify.php — GET /verify?token=...

$token = trim((string) ($_GET['token'] ?? ''));

// Return-to thread: the verification email carries ?next=/w/{token}, and this
// page must hand it to login or the shared-list thread dies here. Same strict
// shape as login/register — never widen this to "anything starting with /".
$next = (string) ($_GET['next'] ?? '');
if (!preg_match('#^/w/[a-f0-9]{32}$#', $next)) {
    $next = '';
}

// Look up the unverified account by token
$stmt = $pdo->prepare(
    'SELECT id, first_name FROM users
     WHERE verification_token = ? AND is_verified = 0
     LIMIT 1'
);
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Account — Wishlet</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-8 border border-slate-100 text-center">
        <?php if ($user): ?>
            <?php
                $upd = $pdo->prepare('UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?');
                $upd->execute([$user['id']]);
            ?>
            <div class="text-4xl mb-3">✅</div>
            <h1 class="text-xl font-bold text-slate-900 mb-2">Email verified!</h1>
            <p class="text-sm text-slate-600 mb-6">
                Thanks, <?= htmlspecialchars((string) $user['first_name'], ENT_QUOTES, 'UTF-8') ?> —
                your account is now active. You can log in and start wishleting.
            </p>
            <a href="<?= htmlspecialchars(url('login') . ($next !== '' ? '?next=' . urlencode($next) : ''), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-block bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-5 py-2.5 rounded-lg text-sm transition">
                Go to Login
            </a>
        <?php else: ?>
            <div class="text-4xl mb-3">❌</div>
            <h1 class="text-xl font-bold text-slate-900 mb-2">Invalid or expired link</h1>
            <p class="text-sm text-slate-600 mb-6">
                This verification link is no longer valid. It may have been used already,
                or the account is already verified.
            </p>
            <a href="<?= htmlspecialchars(url('login'), ENT_QUOTES, 'UTF-8') ?>"
               class="inline-block bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-5 py-2.5 rounded-lg text-sm transition">
                Go to Login
            </a>
        <?php endif; ?>
    </div>
</body>
</html>