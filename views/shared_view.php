<?php
// views/shared_view.php — public gift list
// Provided by app/routes/shared_view.php:
//   $wishlet, $items, $eventLabel, $isAuthenticated, $isOwner, $csrf, $token

$wishletName = htmlspecialchars((string) $wishlet['name'], ENT_QUOTES, 'UTF-8');
$eventLabel  = htmlspecialchars((string) $eventLabel, ENT_QUOTES, 'UTF-8');
$dateLabel   = !empty($wishlet['event_date']) ? date('M j, Y', strtotime($wishlet['event_date'])) : '';
$csrfHtml    = htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8');

// Return-to target for the login/register links
$nextParam   = '?next=' . urlencode('/w/' . $token);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $wishletName ?> — Wishlet</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen antialiased"
      hx-headers='<?= json_encode(['X-CSRF-Token' => csrf_token()], JSON_HEX_APOS | JSON_HEX_TAG) ?>'>
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-3xl mx-auto px-4 py-4 flex items-center justify-between">
            <span class="font-bold text-slate-900">🎁 Wishlet</span>
            <?php if ($isAuthenticated): ?>
                <a href="<?= htmlspecialchars(url('dashboard'), ENT_QUOTES, 'UTF-8') ?>"
                   class="text-sm font-semibold text-slate-600 hover:text-slate-900">My Dashboard</a>
            <?php else: ?>
                <div class="flex items-center gap-2 text-sm">
                    <a href="<?= htmlspecialchars(url('login') . $nextParam, ENT_QUOTES, 'UTF-8') ?>"
                       class="font-semibold text-slate-600 hover:text-slate-900">Log in</a>
                    <a href="<?= htmlspecialchars(url('register') . $nextParam, ENT_QUOTES, 'UTF-8') ?>"
                       class="font-semibold bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg">Sign up</a>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-8">
        <div class="mb-6">
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight"><?= $wishletName ?></h1>
                <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">
                    <?= count($items) ?>
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                <?= $eventLabel ?><?php if ($dateLabel): ?> · <?= htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </p>
        </div>

        <?php if (!$isAuthenticated): ?>
            <div class="mb-6 bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-sm text-emerald-800">
                <strong>You've been invited!</strong>
                <a href="<?= htmlspecialchars(url('login') . $nextParam, ENT_QUOTES, 'UTF-8') ?>" class="underline font-semibold">Log in</a>
                or
                <a href="<?= htmlspecialchars(url('register') . $nextParam, ENT_QUOTES, 'UTF-8') ?>" class="underline font-semibold">create an account</a>
                to reserve gifts from this list.
            </div>
        <?php elseif ($isOwner): ?>
            <div class="mb-6 bg-slate-100 border border-slate-200 rounded-xl p-4 text-sm text-slate-600">
                This is your list as your guests see it. Reserved items show who has them.
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden divide-y divide-slate-100">
            <?php if (empty($items)): ?>
                <p class="text-slate-400 text-sm italic py-8 text-center">This list is empty for now.</p>
            <?php else: ?>
                <?php foreach ($items as $item):
                    $itemId     = (int) $item['id'];
                    $itemName   = htmlspecialchars((string) $item['item_name'], ENT_QUOTES, 'UTF-8');
                    $price      = trim((string) ($item['price'] ?? ''));
                    $claimed    = !empty($item['claimed_by']);
                    $mine       = $claimed && (int) $item['claimed_by'] === (int) ($_SESSION['user_id'] ?? 0);
                    $claimer    = htmlspecialchars((string) ($item['claimed_by_name'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $canReserve = $isAuthenticated && !$isOwner && !$claimed;
                    // Built per-item with BOTH params — this is the fix
                   $claimUrl = htmlspecialchars(
                        url('shared.claim', ['token' => $token, 'id' => $itemId]),
                        ENT_QUOTES, 'UTF-8'
                    );
                ?>
                    <div class="p-4 flex items-center gap-4 <?= ($claimed && !$mine) ? 'opacity-60' : '' ?>">
                        <div class="shrink-0 w-14 h-14 rounded-lg border border-slate-200 bg-slate-100 flex items-center justify-center overflow-hidden">
                            <?php if (!empty($item['image_url'])): ?>
                                <img src="<?= htmlspecialchars((string) $item['image_url'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="" loading="lazy" class="w-full h-full object-cover"
                                     onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                                <span class="hidden text-slate-400">🎁</span>
                            <?php else: ?>
                                <span class="text-slate-400">🎁</span>
                            <?php endif; ?>
                        </div>

                        <div class="min-w-0 flex-1">
                            <?php if (!empty($item['product_url'])): ?>
                                <a href="<?= htmlspecialchars((string) $item['product_url'], ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank" rel="noopener noreferrer"
                                   class="font-medium text-slate-900 hover:underline block truncate">
                                    <?= $itemName ?> <span class="text-xs">&nearr;</span>
                                </a>
                            <?php else: ?>
                                <span class="font-medium text-slate-900 block truncate"><?= $itemName ?></span>
                            <?php endif; ?>
                            <p class="text-xs text-slate-400 mt-0.5">
                                <?php if ($price !== ''): ?>
                                    <span class="text-slate-600 font-semibold">
                                        <?= $price[0] === '$' ? htmlspecialchars($price, ENT_QUOTES, 'UTF-8') : '$' . htmlspecialchars($price, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    &middot;
                                <?php endif; ?>
                                Gift idea for <?= $wishletName ?>
                            </p>
                        </div>

                        <?php if ($mine): ?>
                            <div class="shrink-0 flex items-center gap-2">
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">
                                    Reserved by you
                                </span>
                                <form method="POST" action="<?= $claimUrl ?>">
                                    <input type="hidden" name="csrf" value="<?= $csrfHtml ?>">
                                    <input type="hidden" name="action" value="unclaim">
                                    <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-red-600 hover:underline">
                                        Undo
                                    </button>
                                </form>
                            </div>
                        <?php elseif ($claimed): ?>
                            <span class="shrink-0 inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-full bg-slate-200 text-slate-600">
                                Reserved<?= ($isAuthenticated && $claimer !== '') ? ' by ' . $claimer : '' ?>
                            </span>
                        <?php elseif ($canReserve): ?>
                            <form method="POST" action="<?= $claimUrl ?>" class="shrink-0">
                                <input type="hidden" name="csrf" value="<?= $csrfHtml ?>">
                                <input type="hidden" name="action" value="claim">
                                <button type="submit"
                                        class="px-3 py-1.5 text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition">
                                    Reserve this gift
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>