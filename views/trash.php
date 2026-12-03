<?php
$deletedItems  = $deletedItems ?? [];
$deletedGroups = $deletedGroups ?? [];

// One-shot flash from a restore POST. Unset on read so refreshing is quiet.
$flash = $_SESSION['trash_flash'] ?? null;
unset($_SESSION['trash_flash']);

$esc  = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$base = htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trash - Wishlet</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen"
      hx-headers='<?= json_encode(['X-CSRF-Token' => csrf_token()], JSON_HEX_APOS | JSON_HEX_TAG) ?>'>
    <?php include __DIR__ . '/partials/nav.php'; ?>

    <main class="max-w-3xl mx-auto px-4 py-8 space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Trash</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Deleted items and groups live here until you restore them.
                </p>
            </div>
            <a href="<?= $base ?>/"
               class="text-sm font-medium text-slate-600 hover:text-slate-900 px-3 py-2 rounded-lg border border-slate-200 bg-white">
                Back to Dashboard
            </a>
        </div>

        <?php if ($flash): ?>
            <div class="px-4 py-3 rounded-xl border text-sm bg-emerald-50 border-emerald-200 text-emerald-800">
                <?php if ($flash['kind'] === 'group'): ?>
                    Group <strong><?= $esc($flash['name']) ?></strong> restored.
                    Its items stayed where you moved them when the group was deleted.
                <?php else: ?>
                    Item <strong><?= $esc($flash['name']) ?></strong> restored<?php if (!empty($flash['moved'])): ?>
                        to Unassigned — its group was deleted too.<?php else: ?>.<?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($deletedItems) && empty($deletedGroups)): ?>
            <section class="bg-white rounded-2xl p-10 border border-slate-200 shadow-sm text-center">
                <p class="text-sm font-semibold text-slate-700">Trash is empty.</p>
                <p class="text-xs text-slate-500 mt-1">Nothing to restore — everything you saved is still in place.</p>
            </section>
        <?php else: ?>

            <section class="space-y-3">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600">Deleted items</h2>
                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-bold rounded-full bg-slate-200 text-slate-700">
                        <?= count($deletedItems) ?>
                    </span>
                </div>

                <?php if (empty($deletedItems)): ?>
                    <p class="text-sm text-slate-400 italic py-6 text-center bg-white rounded-xl border border-dashed border-slate-200">
                        No deleted items.
                    </p>
                <?php else: ?>
                    <ul class="space-y-3">
                        <?php foreach ($deletedItems as $item): ?>
                            <?php
                            $parentDeleted = $item['wishlet_id'] !== null
                                && ($item['wishlet_name'] === null || $item['wishlet_deleted_at'] !== null);
                            $eventDate = date('M j, Y', strtotime((string) $item['deleted_at']));
                            ?>
                            <li class="flex items-start gap-4 bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                                <?php if (!empty($item['image_url'])): ?>
                                    <img src="<?= $esc($item['image_url']) ?>" alt=""
                                         class="w-14 h-14 shrink-0 rounded-lg border border-slate-200 bg-slate-50 object-cover">
                                <?php else: ?>
                                    <div class="w-14 h-14 shrink-0 rounded-lg bg-slate-100 grid place-items-center text-slate-400 text-lg">
                                        🎁
                                    </div>
                                <?php endif; ?>

                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-baseline gap-2">
                                        <span class="font-semibold text-slate-900 truncate"><?= $esc($item['item_name']) ?></span>
                                        <?php if ($item['price'] !== null && $item['price'] !== ''): ?>
                                            <span class="text-xs text-slate-500">$<?= number_format((float) $item['price'], 2) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1">
                                        Deleted <?= $esc($eventDate) ?>
                                        <?php if ($item['wishlet_id'] === null): ?>
                                            · was unassigned
                                        <?php elseif ($parentDeleted): ?>
                                            · was in <?= $item['wishlet_name'] !== null ? $esc($item['wishlet_name']) : 'a deleted group' ?>
                                            · restoring puts it in Unassigned
                                        <?php else: ?>
                                            · was in <?= $esc($item['wishlet_name']) ?>
                                        <?php endif; ?>
                                    </p>
                                    <?php if (!empty($item['product_url'])): ?>
                                        <a href="<?= $esc($item['product_url']) ?>" target="_blank" rel="noopener noreferrer"
                                           class="inline-block text-xs text-blue-600 hover:underline mt-1">View product</a>
                                    <?php endif; ?>
                                </div>

                                <form method="POST"
                                      action="<?= $esc(url('item.restore', ['id' => $item['id']])) ?>"
                                      class="shrink-0">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                            class="px-3 py-1.5 text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition">
                                        Restore
                                    </button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="space-y-3">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600">Deleted groups</h2>
                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-bold rounded-full bg-slate-200 text-slate-700">
                        <?= count($deletedGroups) ?>
                    </span>
                </div>

                <?php if (empty($deletedGroups)): ?>
                    <p class="text-sm text-slate-400 italic py-6 text-center bg-white rounded-xl border border-dashed border-slate-200">
                        No deleted groups.
                    </p>
                <?php else: ?>
                    <ul class="space-y-3">
                        <?php foreach ($deletedGroups as $group): ?>
                            <?php
                            $eventLabel = ucwords(str_replace('_', ' ', (string) $group['event_type']));
                            $eventDate  = date('M j, Y', strtotime((string) $group['deleted_at']));
                            ?>
                            <li class="flex items-start justify-between gap-4 bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900 truncate"><?= $esc($group['name']) ?></p>
                                    <p class="text-xs text-slate-500 mt-1">
                                        <?= $esc($eventLabel) ?> · Deleted <?= $esc($eventDate) ?>
                                    </p>
                                    <p class="text-xs text-slate-400 mt-1">
                                        Items were moved out when this group was deleted; they stay where you put them.
                                    </p>
                                </div>
                                <form method="POST"
                                      action="<?= $esc(url('wishlet.restore', ['id' => $group['id']])) ?>"
                                      class="shrink-0">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                            class="px-3 py-1.5 text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition">
                                        Restore
                                    </button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
