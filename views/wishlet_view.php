<?php
// views/wishlet_view.php
// Provided by index.php: $wishlet, $items, $wishlets, $base, $userName, $wishlistCount

$base        = $base ?? (function_exists('appBasePath') ? appBasePath() : '');
$wishletId   = (int) $wishlet['id'];
$wishletName = htmlspecialchars((string) $wishlet['name'], ENT_QUOTES, 'UTF-8');
$eventLabel  = $wishlet['event_type_label']
    ?: ucwords(str_replace('_', ' ', (string) ($wishlet['event_type'] ?? 'general')));
$eventLabel  = htmlspecialchars($eventLabel, ENT_QUOTES, 'UTF-8');
$dateLabel   = !empty($wishlet['event_date'])
    ? date('M j, Y', strtotime($wishlet['event_date']))
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $wishletName ?> — Wishlet</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/htmx.org@2.0.4"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen antialiased">
<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="max-w-3xl mx-auto px-4 py-8">

    <!-- Header -->
    <div class="flex items-center justify-between gap-4 mb-6">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight truncate"><?= $wishletName ?></h1>
                <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">
                    <?= count($items) ?>
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                <?= $eventLabel ?><?php if ($dateLabel): ?> · <?= htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </p>
        </div>
        <a href="<?= htmlspecialchars($base . '/', ENT_QUOTES, 'UTF-8') ?>"
           class="shrink-0 bg-white hover:bg-slate-100 text-slate-700 font-semibold px-4 py-2 rounded-xl border border-slate-200 shadow-sm text-sm transition">
            &larr; Back to Dashboard
        </a>
    </div>

    <!-- Item rows -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden divide-y divide-slate-100">
        <?php if (empty($items)): ?>
            <p class="text-slate-400 text-sm italic py-8 text-center bg-slate-50 border-b border-dashed border-slate-200 m-4 rounded-xl">
                No items in this group yet. Save something with the bookmarklet,
                then assign it to this group from the dashboard.
            </p>
        <?php else: ?>
            <?php foreach ($items as $item):
                $itemId    = (int) $item['id'];
                $itemName  = htmlspecialchars((string) $item['item_name'], ENT_QUOTES, 'UTF-8');
                $hasUrl    = !empty($item['product_url']);
                $itemUrl   = $hasUrl ? htmlspecialchars((string) $item['product_url'], ENT_QUOTES, 'UTF-8') : '';
                $price     = trim((string) ($item['price'] ?? ''));
                $priceHtml = $price !== ''
                    ? ($price[0] === '$' ? htmlspecialchars($price, ENT_QUOTES, 'UTF-8') : '$' . htmlspecialchars($price, ENT_QUOTES, 'UTF-8'))
                    : '';
                $updateUrl = htmlspecialchars($base . '/wishlist-items/' . $itemId . '/update', ENT_QUOTES, 'UTF-8');
            ?>
                <div class="p-4 hover:bg-slate-50 transition">
                    <div class="flex items-center gap-4">
                        <!-- Thumbnail -->
                        <div class="shrink-0 w-14 h-14 rounded-lg border border-slate-200 bg-slate-100 flex items-center justify-center overflow-hidden">
                            <?php if (!empty($item['image_url'])): ?>
                                <img src="<?= htmlspecialchars((string) $item['image_url'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="" loading="lazy"
                                     class="w-full h-full object-cover"
                                     onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                                <span class="hidden text-slate-400">🎁</span>
                            <?php else: ?>
                                <span class="text-slate-400">🎁</span>
                            <?php endif; ?>
                        </div>

                        <!-- Name / meta -->
                        <div class="min-w-0 flex-1">
                            <?php if ($hasUrl): ?>
                                <a href="<?= $itemUrl ?>" target="_blank" rel="noopener noreferrer"
                                   class="font-medium text-green-700 hover:underline block truncate">
                                    <?= $itemName ?> <span class="text-xs">&nearr;</span>
                                </a>
                            <?php else: ?>
                                <span class="font-medium text-slate-700 block truncate"><?= $itemName ?></span>
                            <?php endif; ?>
                            <p class="text-xs text-slate-400 mt-0.5">
                                <?php if ($priceHtml !== ''): ?>
                                    <span class="text-slate-600 font-semibold"><?= $priceHtml ?></span>
                                    &middot;
                                <?php endif; ?>
                                Added on <?= date('M j, Y', strtotime($item['created_at'])) ?>
                            </p>
                        </div>

                        <!-- Edit toggle -->
                        <button type="button"
                                onclick="document.getElementById('edit-form-<?= $itemId ?>').classList.toggle('hidden');"
                                class="shrink-0 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition">
                            Edit
                        </button>
                    </div>

                    <!-- Inline edit form -->
                    <form method="POST" action="<?= $updateUrl ?>" id="edit-form-<?= $itemId ?>"
                          class="hidden mt-4 space-y-3 bg-slate-50 border border-slate-200 rounded-xl p-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1" for="item-name-<?= $itemId ?>">Item Name</label>
                            <input type="text" id="item-name-<?= $itemId ?>" name="item_name" required maxlength="200"
                                   value="<?= $itemName ?>"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1" for="item-price-<?= $itemId ?>">Price (optional)</label>
                            <input type="text" id="item-price-<?= $itemId ?>" name="price" maxlength="50"
                                   value="<?= htmlspecialchars($price, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 49.99"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1" for="item-wishlet-<?= $itemId ?>">Wishlet Group</label>
                            <select id="item-wishlet-<?= $itemId ?>" name="wishlet_id"
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                <option value="">Unassigned</option>
                                <?php foreach ($wishlets as $g): ?>
                                    <option value="<?= (int) $g['id'] ?>" <?= ((int) $g['id'] === $wishletId) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) $g['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <button type="submit"
                                    class="px-4 py-2 text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition">
                                Save Changes
                            </button>
                            <button type="button"
                                    onclick="document.getElementById('edit-form-<?= $itemId ?>').classList.add('hidden');"
                                    class="px-4 py-2 text-sm font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg transition">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
</body>
</html>