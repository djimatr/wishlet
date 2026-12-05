<?php
$base = $base ?? (function_exists('appBasePath') ? appBasePath() : '');
$wishlistItems = $wishlistItems ?? [];
$userWishlets = $userWishlets ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unassigned Items - Wishlet</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen"
      hx-headers='<?= json_encode(['X-CSRF-Token' => csrf_token()], JSON_HEX_APOS | JSON_HEX_TAG) ?>'>
    <main class="max-w-3xl mx-auto px-4 py-8">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Unassigned Items</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Assign items without an event to one of your wishlet groups.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="<?= htmlspecialchars(url('dashboard'), ENT_QUOTES, 'UTF-8') ?>"
                   class="text-sm font-medium text-slate-600 hover:text-slate-900 px-3 py-2 rounded-lg border border-slate-200 bg-white">
                    Back to Dashboard
                </a>
            </div>
        </div>

        <section class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <?php if (empty($wishlistItems)): ?>
                <p class="text-slate-400 text-sm italic py-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">
                    No unassigned items! Everything is attached to a wishlet group.
                </p>
            <?php elseif (empty($userWishlets)): ?>
                <div class="text-center py-8 bg-slate-50 rounded-xl border border-dashed border-slate-200 space-y-2">
                    <p class="text-sm text-slate-600 font-medium">You don't have any wishlet groups yet.</p>
                    <p class="text-xs text-slate-500">Create a wishlet group on the dashboard first so you can assign items to it.</p>
                </div>
            <?php else: ?>
                <ul class="space-y-3">
                    <?php foreach ($wishlistItems as $item): ?>
                        <?php
                        $itemId = (int) $item['id'];
                        $itemName = htmlspecialchars((string) $item['item_name'], ENT_QUOTES, 'UTF-8');
                        $assignAction = htmlspecialchars($base . '/wishlist-items/' . $itemId . '/assign', ENT_QUOTES, 'UTF-8');
                        ?>
                        <li id="item-<?= $itemId ?>" class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm">
                            <div class="min-w-0 flex-1">
                                <?php if (!empty($item['product_url'])): ?>
                                    <a href="<?= htmlspecialchars((string) $item['product_url'], ENT_QUOTES, 'UTF-8') ?>"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="font-medium text-green-700 hover:underline flex items-center gap-1.5 truncate">
                                        <span class="truncate"><?= $itemName ?></span>
                                        <span class="text-xs shrink-0">🔗</span>
                                    </a>
                                <?php else: ?>
                                    <span class="font-medium text-slate-700 truncate block"><?= $itemName ?></span>
                                <?php endif; ?>
                            </div>

                            <form method="POST" action="<?= $assignAction ?>" class="flex items-center gap-2 shrink-0">
                                <?= csrf_field() ?>
                                <label for="wishlet-select-<?= $itemId ?>" class="sr-only">
                                    Assign <?= $itemName ?> to a wishlet group
                                </label>
                                <select id="wishlet-select-<?= $itemId ?>"
                                        name="wishlet_id"
                                        onchange="if (this.value) { this.form.submit(); }"
                                        class="text-xs rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                    <option value="" selected disabled>Choose wishlet group...</option>
                                    <?php foreach ($userWishlets as $group): ?>
                                        <option value="<?= (int) $group['id'] ?>">
                                            <?= htmlspecialchars((string) $group['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit"
                                        class="text-xs font-semibold px-3 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition">
                                    Assign
                                </button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>