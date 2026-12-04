<?php
$assignments = $assignments ?? [];

$flash = $_SESSION['santa_flash'] ?? null;
unset($_SESSION['santa_flash']);

$esc  = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$base = htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Secret Santa — Wishlet</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen"
      hx-headers='<?= json_encode(['X-CSRF-Token' => csrf_token()], JSON_HEX_APOS | JSON_HEX_TAG) ?>'>
    <?php include __DIR__ . '/partials/nav.php'; ?>

    <main class="max-w-3xl mx-auto px-4 py-8 space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">My Secret Santa</h1>
            <p class="text-sm text-slate-500 mt-1">
                Only you can see who you're buying for. Keep it a surprise.
            </p>
        </div>

        <?php if ($flash): ?>
            <?php
            $flashClass = $flash['kind'] === 'error'
                ? 'bg-red-50 border-red-200 text-red-800'
                : 'bg-emerald-50 border-emerald-200 text-emerald-800';
            ?>
            <div class="px-4 py-3 rounded-xl border text-sm <?= $flashClass ?>">
                <?= $esc($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($assignments)): ?>
            <section class="bg-white rounded-2xl p-10 border border-slate-200 shadow-sm text-center">
                <p class="text-sm font-semibold text-slate-700">No assignments yet.</p>
                <p class="text-xs text-slate-500 mt-1">
                    When a group you were invited to runs a Secret Santa draw, your recipient appears here.
                </p>
            </section>
        <?php else: ?>
            <ul class="space-y-3">
                <?php foreach ($assignments as $a): ?>
                    <?php
                    // Built in the route from the group's participant list: two
                    // people can share a name, and this is the only place the
                    // recipient is identified.
                    $receiver = $labelsByAssignment[(int) $a['id']] ?? 'Someone';
                    ?>
                    <li class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <?= $esc($a['list_name']) ?>
                                </p>
                                <p class="mt-2 text-lg font-semibold text-slate-900">
                                    You're buying for <span class="text-emerald-700"><?= $esc($receiver) ?></span>
                                </p>
                                <p class="text-xs text-slate-400 mt-1">
                                    Drawn <?= $esc(date('M j, Y', strtotime((string) $a['drawn_at']))) ?>
                                    <?php if (!empty($a['notified_at'])): ?>
                                        · notified <?= $esc(date('M j', strtotime((string) $a['notified_at']))) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <?php if (!empty($a['token'])): ?>
                                    <a href="<?= $esc(url('shared.view', ['token' => $a['token']])) ?>"
                                       class="px-3 py-1.5 text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition">
                                        View wish list
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($a['email'])): ?>
                                    <form method="POST" action="<?= $esc(url('santa.resend', ['id' => $a['id']])) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                                class="px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition">
                                            Email me again
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</body>
</html>
